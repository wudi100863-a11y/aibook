<?php

namespace App\Services;

use App\Models\AiSkill;
use App\Models\AiSkillPurchase;
use App\Models\BillingPlan;
use App\Models\CreatorEarningLog;
use App\Models\PaymentOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SkillCommerceService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly BillingService $billing,
    )
    {
    }

    public function createPurchaseOrder(User $user, AiSkill $skill, string $channel): array
    {
        abort_unless($skill->isPublished(), 404);

        if ($skill->creator_user_id === $user->id || $skill->isFree() || $skill->is_official || $skill->is_core) {
            $purchase = $this->grantPurchase($user, $skill);

            return [
                'order' => null,
                'purchase' => $purchase,
                'payment' => ['message' => '免费或自有 Skill 已直接开通。'],
            ];
        }

        if (AiSkillPurchase::where('user_id', $user->id)->where('ai_skill_id', $skill->id)->exists()) {
            throw ValidationException::withMessages(['skill' => '你已经拥有这个 Skill。']);
        }

        $order = PaymentOrder::create([
            'order_no' => 'SK'.now()->format('YmdHis').Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'payable_type' => AiSkill::class,
            'payable_id' => $skill->id,
            'channel' => $channel,
            'amount_cents' => $skill->price_cents,
            'status' => 'pending',
        ]);

        return [
            'order' => $order,
            'purchase' => null,
            'payment' => $this->gateway->createPayment($order),
        ];
    }

    public function markOrderPaid(PaymentOrder $order, ?string $providerTradeNo = null, array $payload = []): PaymentOrder
    {
        return DB::transaction(function () use ($order, $providerTradeNo, $payload) {
            $order = PaymentOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === 'paid') {
                return $order;
            }

            $order->update([
                'status' => 'paid',
                'provider_trade_no' => $providerTradeNo,
                'provider_payload' => $payload,
                'paid_at' => now(),
            ]);

            if ($order->payable_type === AiSkill::class) {
                /** @var AiSkill|null $skill */
                $skill = AiSkill::find($order->payable_id);
                if ($skill) {
                    $this->grantPurchase($order->user, $skill, $order);
                    $this->recordEarning($order->user, $skill, $order);
                }
            }

            if ($order->payable_type === BillingPlan::class) {
                /** @var BillingPlan|null $plan */
                $plan = BillingPlan::find($order->payable_id);
                if ($plan) {
                    $this->billing->grantPurchase($order->user, $plan, $order);
                }
            }

            return $order->fresh();
        });
    }

    public function grantPurchase(User $user, AiSkill $skill, ?PaymentOrder $order = null): AiSkillPurchase
    {
        return AiSkillPurchase::firstOrCreate([
            'user_id' => $user->id,
            'ai_skill_id' => $skill->id,
        ], [
            'payment_order_id' => $order?->id,
            'is_permanent' => true,
            'purchased_at' => now(),
        ]);
    }

    private function recordEarning(User $buyer, AiSkill $skill, PaymentOrder $order): void
    {
        if (! $skill->creator_user_id || $skill->creator_user_id === $buyer->id || $order->amount_cents <= 0) {
            return;
        }

        if (CreatorEarningLog::where('payment_order_id', $order->id)->exists()) {
            return;
        }

        $creatorAmount = (int) floor($order->amount_cents * $skill->commission_rate / 100);

        CreatorEarningLog::create([
            'creator_user_id' => $skill->creator_user_id,
            'buyer_user_id' => $buyer->id,
            'ai_skill_id' => $skill->id,
            'payment_order_id' => $order->id,
            'gross_amount_cents' => $order->amount_cents,
            'creator_amount_cents' => $creatorAmount,
            'platform_amount_cents' => $order->amount_cents - $creatorAmount,
            'commission_rate' => $skill->commission_rate,
            'status' => 'available',
        ]);
    }
}
