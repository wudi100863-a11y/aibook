<?php

namespace App\Services;

use App\Models\AiGenerationJob;
use App\Models\BillingPlan;
use App\Models\BillingSetting;
use App\Models\PaymentOrder;
use App\Models\QuotaLedger;
use App\Models\User;
use App\Models\UserQuotaWallet;
use App\Models\UserSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function settings(): BillingSetting
    {
        return BillingSetting::query()->firstOrCreate([], [
            'free_words_per_month' => 10000,
            'overdraft_limit_words' => 3000,
            'free_quota_enabled' => true,
            'overdraft_enabled' => true,
        ]);
    }

    public function plans(): array
    {
        return [
            'subscriptions' => BillingPlan::query()
                ->where('type', 'membership')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'quota_packs' => BillingPlan::query()
                ->where('type', 'quota_pack')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
        ];
    }

    public function wallet(User $user): UserQuotaWallet
    {
        $settings = $this->settings();
        $wallet = UserQuotaWallet::query()->firstOrCreate(['user_id' => $user->id], [
            'free_cycle_key' => null,
            'subscription_words_remaining' => 0,
            'free_words_remaining' => $settings->free_quota_enabled ? $settings->free_words_per_month : 0,
            'pack_words_remaining' => 0,
            'overdraft_used_words' => 0,
            'overdraft_limit_words' => $settings->overdraft_enabled ? $settings->overdraft_limit_words : 0,
            'total_generated_words' => 0,
            'total_ai_calls' => 0,
        ]);

        $cycleKey = now()->format('Y-m');
        if ($wallet->free_cycle_key !== $cycleKey) {
            $wallet->free_cycle_key = $cycleKey;
            $wallet->free_words_remaining = $settings->free_quota_enabled ? $settings->free_words_per_month : 0;
            $wallet->save();
        }

        $wallet->overdraft_limit_words = $settings->overdraft_enabled ? $settings->overdraft_limit_words : 0;
        $wallet->save();

        return $wallet->fresh();
    }

    public function summary(User $user): array
    {
        $wallet = $this->wallet($user);
        $subscription = UserSubscription::query()
            ->with('plan')
            ->where('user_id', $user->id)
            ->first();

        return [
            'wallet' => $wallet,
            'subscription' => $subscription,
            'available_words' => $this->availableWords($user),
            'subscription_words_remaining' => $wallet->subscription_words_remaining,
            'used_words_this_month' => $wallet->total_generated_words,
            'free_words_remaining' => $wallet->free_words_remaining,
            'pack_words_remaining' => $wallet->pack_words_remaining,
            'overdraft_used_words' => $wallet->overdraft_used_words,
            'overdraft_limit_words' => $wallet->overdraft_limit_words,
        ];
    }

    public function availableWords(User $user): int
    {
        $wallet = $this->wallet($user);

        return max(0, $wallet->subscription_words_remaining + $wallet->free_words_remaining + $wallet->pack_words_remaining + ($wallet->overdraft_limit_words - $wallet->overdraft_used_words));
    }

    public function ensureCanSpend(User $user, int $words): void
    {
        if ($words <= 0) {
            return;
        }

        if ($words > $this->availableWords($user)) {
            throw ValidationException::withMessages([
                'instruction' => '当前剩余额度不足，请购买会员或额度包后再继续。',
            ]);
        }
    }

    public function reserveForJob(User $user, int $words, AiGenerationJob $job): void
    {
        $this->ensureCanSpend($user, $words);

        DB::transaction(function () use ($user, $words, $job): void {
            $wallet = UserQuotaWallet::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $remaining = $words;
            $subscription = 0;
            $free = 0;
            $pack = 0;
            $overdraft = 0;

            if ($wallet->subscription_words_remaining > 0) {
                $fromSubscription = min($remaining, $wallet->subscription_words_remaining);
                $wallet->subscription_words_remaining -= $fromSubscription;
                $remaining -= $fromSubscription;
                $subscription = $fromSubscription;
            }

            if ($remaining > 0 && $wallet->free_words_remaining > 0) {
                $fromFree = min($remaining, $wallet->free_words_remaining);
                $wallet->free_words_remaining -= $fromFree;
                $remaining -= $fromFree;
                $free = $fromFree;
            }

            if ($remaining > 0 && $wallet->pack_words_remaining > 0) {
                $fromPack = min($remaining, $wallet->pack_words_remaining);
                $wallet->pack_words_remaining -= $fromPack;
                $remaining -= $fromPack;
                $pack = $fromPack;
            }

            if ($remaining > 0) {
                $wallet->overdraft_used_words += $remaining;
                $overdraft = $remaining;
            }

            $wallet->save();

            $job->update([
                'reserved_words' => $words,
                'reserved_subscription_words' => $subscription,
                'reserved_free_words' => $free,
                'reserved_pack_words' => $pack,
                'reserved_overdraft_words' => $overdraft,
            ]);
        });
    }

    public function releaseReservation(AiGenerationJob $job): void
    {
        DB::transaction(function () use ($job): void {
            $wallet = UserQuotaWallet::query()->where('user_id', $job->user_id)->lockForUpdate()->firstOrFail();

            $wallet->subscription_words_remaining += (int) $job->reserved_subscription_words;
            $wallet->free_words_remaining += (int) $job->reserved_free_words;
            $wallet->pack_words_remaining += (int) $job->reserved_pack_words;
            $wallet->overdraft_used_words = max(0, $wallet->overdraft_used_words - (int) $job->reserved_overdraft_words);
            $wallet->save();

            $this->ledger($job->user, $job, 'refund', (int) $job->reserved_words, $this->walletBalance($wallet), 'AI 生成失败退款');
        });
    }

    public function finalizeConsumption(AiGenerationJob $job, int $actualWords): void
    {
        DB::transaction(function () use ($job, $actualWords): void {
            $wallet = UserQuotaWallet::query()->where('user_id', $job->user_id)->lockForUpdate()->firstOrFail();
            $reserved = max(0, (int) $job->reserved_words);
            $actualWords = max(0, $actualWords);

            if ($actualWords < $reserved) {
                $unused = $reserved - $actualWords;
                $wallet->subscription_words_remaining += min($unused, (int) $job->reserved_subscription_words);
                $unused -= min($unused, (int) $job->reserved_subscription_words);
                $wallet->free_words_remaining += min($unused, (int) $job->reserved_free_words);
                $unused -= min($unused, (int) $job->reserved_free_words);
                $wallet->pack_words_remaining += min($unused, (int) $job->reserved_pack_words);
                $unused -= min($unused, (int) $job->reserved_pack_words);
                $wallet->overdraft_used_words = max(0, $wallet->overdraft_used_words - $unused);
                $wallet->save();
            } elseif ($actualWords > $reserved) {
                $this->spendFromWallet($wallet, $actualWords - $reserved);
            }

            $wallet->total_generated_words += $actualWords;
            $wallet->total_ai_calls += 1;
            $wallet->last_ai_at = now();
            $wallet->save();

            $this->ledger($job->user, $job, 'consumption', -$actualWords, $this->walletBalance($wallet), 'AI 生成完成');

            $job->update(['consumed_words' => $actualWords]);
        });
    }

    public function grantPurchase(User $user, BillingPlan $plan, PaymentOrder $order): array
    {
        return DB::transaction(function () use ($user, $plan, $order): array {
            if ($plan->type === 'membership') {
                $subscription = UserSubscription::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'billing_plan_id' => $plan->id,
                        'payment_order_id' => $order->id,
                        'status' => 'active',
                        'starts_at' => now(),
                        'ends_at' => now()->addDays((int) ($plan->period_days ?: 30)),
                        'words_granted' => $plan->included_words,
                        'words_remaining' => $plan->included_words,
                        'last_renewed_at' => now(),
                    ]
                );

                $wallet = $this->wallet($user);
                $wallet->subscription_words_remaining += $plan->included_words;
                $wallet->save();

                $this->ledger($user, null, 'membership', $plan->included_words, $this->walletBalance($wallet), '开通会员', $order);

                return ['subscription' => $subscription->fresh('plan'), 'wallet' => $wallet->fresh()];
            }

            $wallet = $this->wallet($user);
            $wallet->pack_words_remaining += $plan->included_words;
            $wallet->save();

            $this->ledger($user, null, 'quota_pack', $plan->included_words, $this->walletBalance($wallet), '购买额度包', $order);

            return ['wallet' => $wallet->fresh()];
        });
    }

    public function recordLedger(User $user, string $source, int $wordsDelta, string $reason, ?PaymentOrder $order = null): void
    {
        $wallet = $this->wallet($user);
        $this->ledger($user, null, $source, $wordsDelta, $this->walletBalance($wallet), $reason, $order);
    }

    private function walletBalance(UserQuotaWallet $wallet): int
    {
        return max(0, $wallet->subscription_words_remaining + $wallet->free_words_remaining + $wallet->pack_words_remaining + ($wallet->overdraft_limit_words - $wallet->overdraft_used_words));
    }

    private function spendFromWallet(UserQuotaWallet $wallet, int $words): void
    {
        $remaining = $words;

        if ($wallet->subscription_words_remaining > 0) {
            $used = min($remaining, $wallet->subscription_words_remaining);
            $wallet->subscription_words_remaining -= $used;
            $remaining -= $used;
        }

        if ($remaining > 0 && $wallet->free_words_remaining > 0) {
            $used = min($remaining, $wallet->free_words_remaining);
            $wallet->free_words_remaining -= $used;
            $remaining -= $used;
        }

        if ($remaining > 0 && $wallet->pack_words_remaining > 0) {
            $used = min($remaining, $wallet->pack_words_remaining);
            $wallet->pack_words_remaining -= $used;
            $remaining -= $used;
        }

        if ($remaining > 0) {
            $wallet->overdraft_used_words += $remaining;
        }

        $wallet->save();
    }

    private function ledger(User $user, ?AiGenerationJob $job, string $source, int $wordsDelta, int $balanceAfterWords, string $reason, ?PaymentOrder $order = null): void
    {
        QuotaLedger::create([
            'user_id' => $user->id,
            'payment_order_id' => $order?->id,
            'ai_generation_job_id' => $job?->id,
            'source' => $source,
            'direction' => $wordsDelta >= 0 ? 'credit' : 'debit',
            'words_delta' => $wordsDelta,
            'balance_after_words' => $balanceAfterWords,
            'reason' => $reason,
            'metadata' => [
                'job_no' => $job?->job_no,
                'payment_order_no' => $order?->order_no,
            ],
        ]);
    }
}
