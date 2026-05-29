<?php

namespace App\Http\Controllers;

use App\Models\AiCallLog;
use App\Models\AiSkill;
use App\Models\Announcement;
use App\Models\BillingPlan;
use App\Models\CreatorEarningLog;
use App\Models\NovelProject;
use App\Models\PaymentOrder;
use App\Models\PayoutRequest;
use App\Models\QuotaLedger;
use App\Services\BillingService;
use Illuminate\Http\Request;

class UserCenterController extends Controller
{
    public function __construct(private readonly BillingService $billing)
    {
    }

    public function show(Request $request): array
    {
        $user = $request->user();
        $billingSummary = $this->billing->summary($user);
        $ownedSkillIds = $user->skillPurchases()->pluck('ai_skill_id')->all();
        $availableEarnings = CreatorEarningLog::query()
            ->where('creator_user_id', $user->id)
            ->where('status', 'available')
            ->sum('creator_amount_cents');
        $pendingPayouts = PayoutRequest::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount_cents');

        return [
            'version' => '1.0.8',
            'user' => $user,
            'stats' => [
                'projects' => NovelProject::where('user_id', $user->id)->count(),
                'ai_calls' => AiCallLog::where('user_id', $user->id)->count(),
                'total_tokens' => AiCallLog::where('user_id', $user->id)->sum('total_tokens'),
                'available_words' => $billingSummary['available_words'],
                'subscription_words_remaining' => $billingSummary['subscription_words_remaining'],
                'free_words_remaining' => $billingSummary['free_words_remaining'],
                'pack_words_remaining' => $billingSummary['pack_words_remaining'],
                'overdraft_used_words' => $billingSummary['overdraft_used_words'],
                'overdraft_limit_words' => $billingSummary['overdraft_limit_words'],
                'owned_skills' => count($ownedSkillIds),
                'available_earnings_cents' => $availableEarnings,
                'pending_payouts_cents' => $pendingPayouts,
            ],
            'billing' => $billingSummary,
            'plans' => $this->billing->plans(),
            'owned_skill_ids' => $ownedSkillIds,
            'recent_projects' => NovelProject::where('user_id', $user->id)->latest()->take(5)->get(),
            'recent_orders' => PaymentOrder::where('user_id', $user->id)->latest()->take(10)->get(),
            'recent_ledgers' => QuotaLedger::where('user_id', $user->id)->latest()->take(10)->get(),
            'announcements' => Announcement::where('is_published', true)->latest()->take(5)->get(),
            'recommended_skills' => AiSkill::query()
                ->where('review_status', 'approved')
                ->where('publish_status', 'published')
                ->orderByDesc('is_core')
                ->orderByDesc('is_recommended')
                ->take(6)
                ->get(),
            'payout_requests' => PayoutRequest::where('user_id', $user->id)->latest()->take(10)->get(),
        ];
    }
}
