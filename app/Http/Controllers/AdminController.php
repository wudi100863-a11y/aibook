<?php

namespace App\Http\Controllers;

use App\Models\AiCallLog;
use App\Models\AiGenerationJob;
use App\Models\AiSkill;
use App\Models\Announcement;
use App\Models\BillingPlan;
use App\Models\BillingSetting;
use App\Models\ContentAudit;
use App\Models\DraftCandidate;
use App\Models\InvitationCode;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use App\Models\PaymentOrder;
use App\Models\PayoutRequest;
use App\Models\QuotaLedger;
use App\Models\User;
use App\Models\UserQuotaWallet;
use App\Services\BillingService;
use App\Services\ChapterWorkflowService;
use App\Services\AiModelService;
use App\Services\AiStaleJobService;
use App\Services\PaymentGatewaySettings;
use App\Services\SkillCommerceService;
use App\Services\TenChapterGuideService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(
        private readonly ChapterWorkflowService $workflow,
        private readonly BillingService $billing,
        private readonly AiModelService $models,
        private readonly SkillCommerceService $commerce,
        private readonly AiStaleJobService $staleJobs,
        private readonly TenChapterGuideService $tenChapterGuide,
        private readonly PaymentGatewaySettings $paymentGateways,
    ) {
    }

    public function dashboard(): array
    {
        $staleAiJobsCount = $this->staleJobs->count((int) config('ai.jobs.stale_after_minutes', 10));

        return [
            'stats' => [
                'users' => User::count(),
                'projects' => NovelProject::count(),
                'ai_calls' => AiCallLog::count(),
                'skills' => AiSkill::count(),
                'pending_skills' => AiSkill::where('review_status', 'pending_review')->count(),
                'pending_payouts' => PayoutRequest::where('status', 'pending')->count(),
                'ai_jobs_failed' => AiGenerationJob::where('status', 'failed')->count(),
                'stale_ai_jobs' => $staleAiJobsCount,
                'generated_words' => UserQuotaWallet::sum('total_generated_words'),
                'quota_orders' => PaymentOrder::where('payable_type', BillingPlan::class)->count(),
                'ai_success_rate' => round((AiCallLog::where('succeeded', true)->count() / max(AiCallLog::count(), 1)) * 100, 1),
            ],
            'stale_ai_jobs_count' => $staleAiJobsCount,
            'queue_health' => $this->staleJobs->queueHealth((int) config('ai.jobs.stale_after_minutes', 10)),
            'model_health' => $this->modelHealth(),
            'slow_ai_jobs' => AiGenerationJob::query()
                ->where('model_elapsed_ms', '>', 0)
                ->orderByDesc('model_elapsed_ms')
                ->take(10)
                ->get(['id', 'job_no', 'task_type', 'model', 'model_elapsed_ms', 'status', 'created_at']),
            'stale_ai_jobs' => $this->staleJobs->staleQuery((int) config('ai.jobs.stale_after_minutes', 10))
                ->latest()
                ->take(10)
                ->get(['id', 'job_no', 'status', 'phase', 'phase_message', 'queued_at', 'started_at', 'created_at']),
            'recent_calls' => AiCallLog::latest()->take(20)->get(),
            'users' => User::latest()->take(50)->get(['id', 'name', 'email', 'role', 'created_at']),
            'projects' => NovelProject::with('user:id,name,email')->latest()->take(50)->get(),
            'model_configs' => ModelConfig::latest()->get(),
            'model_provider_templates' => $this->models->providerTemplates(),
            'invitation_codes' => InvitationCode::latest()->take(50)->get(),
            'announcements' => Announcement::latest()->take(20)->get(),
            'audits' => ContentAudit::latest()->take(30)->get(),
            'workflow_stats' => $this->workflow->adminHealthOverview(),
            'ten_chapter_stats' => $this->tenChapterStats(),
            'skills' => AiSkill::with('creator:id,name,email')->latest()->take(80)->get(),
            'payment_orders' => PaymentOrder::with('user:id,name,email')->latest()->take(50)->get(),
            'payout_requests' => PayoutRequest::with('user:id,name,email')->latest()->take(50)->get(),
            'billing_settings' => $this->billing->settings(),
            'payment_gateways' => $this->paymentGateways->publicConfigurations(),
            'billing_plans' => BillingPlan::latest()->get(),
            'quota_wallets' => UserQuotaWallet::with('user:id,name,email')->latest()->take(50)->get(),
            'quota_ledgers' => QuotaLedger::with('user:id,name,email')->latest()->take(50)->get(),
            'ai_jobs' => AiGenerationJob::with('user:id,name,email')->latest()->take(50)->get(),
            'version' => '1.0.8',
        ];
    }

    private function modelHealth()
    {
        return AiCallLog::query()
            ->select('model')
            ->selectRaw('count(*) as total_calls')
            ->selectRaw('sum(case when succeeded = 1 then 1 else 0 end) as successful_calls')
            ->selectRaw('avg(duration_ms) as average_duration_ms')
            ->whereNotNull('model')
            ->groupBy('model')
            ->orderByDesc(DB::raw('count(*)'))
            ->take(20)
            ->get()
            ->map(fn ($row) => [
                'model' => $row->model,
                'total_calls' => (int) $row->total_calls,
                'successful_calls' => (int) $row->successful_calls,
                'success_rate' => $row->total_calls > 0 ? round(((int) $row->successful_calls / (int) $row->total_calls) * 100, 1) : 0,
                'average_duration_ms' => (int) round((float) $row->average_duration_ms),
            ]);
    }

    private function tenChapterStats(): array
    {
        $projects = NovelProject::query()
            ->with('user:id,name,email')
            ->latest()
            ->take(20)
            ->get();
        $candidateTotal = DraftCandidate::count();
        $acceptedCandidates = DraftCandidate::where('status', 'accepted')->count();

        return [
            'projects' => $projects->map(function (NovelProject $project): array {
                $guide = $this->tenChapterGuide->guide($project);
                $workflowStats = $this->workflow->projectStats($project);

                return [
                    'id' => $project->id,
                    'title' => $project->title,
                    'user' => $project->user,
                    'current_chapter_index' => $guide['current_chapter']['index'] ?? 0,
                    'completed_chapters' => $guide['progress']['completed_chapters'] ?? 0,
                    'created_chapters' => $guide['progress']['created_chapters'] ?? 0,
                    'progress_percent' => $guide['progress']['percent'] ?? 0,
                    'pending_candidates_count' => collect($guide['chapters'])->sum('pending_candidates_count'),
                    'blocked_steps' => $workflowStats['blocked_steps'],
                    'next_action' => $guide['next_action'],
                    'stage_reminder' => $guide['stage_reminder'],
                    'updated_at' => $project->updated_at,
                ];
            })->values(),
            'candidate_acceptance_rate' => $candidateTotal > 0
                ? round(($acceptedCandidates / $candidateTotal) * 100, 1)
                : 0.0,
            'recent_ai_failures' => AiGenerationJob::query()
                ->where('status', 'failed')
                ->latest()
                ->take(10)
                ->get(['id', 'job_no', 'novel_project_id', 'user_id', 'error_message', 'failed_at', 'created_at']),
        ];
    }

    public function storeInvitation(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:80', 'unique:invitation_codes,code'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $code = InvitationCode::create([
            'code' => $validated['code'] ?? strtoupper(Str::random(10)),
            'label' => $validated['label'] ?? '内测邀请',
            'created_by' => $request->user()->id,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return ['invitation_code' => $code];
    }

    public function storeModelConfig(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'base_url' => ['required', 'url', 'max:255'],
            'api_key' => ['nullable', 'string'],
            'model' => ['required', 'string', 'max:120'],
            'purpose' => ['nullable', 'string', 'max:60'],
            'prompt_cost_per_1k_tokens_cents' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'completion_cost_per_1k_tokens_cents' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'is_active' => ['boolean'],
            'options' => ['nullable', 'array'],
            'options.provider' => ['nullable', 'string', 'max:60'],
            'options.allow_user_select' => ['nullable', 'boolean'],
            'options.timeout_seconds' => ['nullable', 'integer', 'min:10', 'max:600'],
            'options.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'options.temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
        ]);

        $validated['options'] = $this->normalizedModelOptions($validated['options'] ?? []);

        $validated['purpose'] = 'general';

        return ['model_config' => ModelConfig::create($validated + ['is_active' => true])];
    }

    public function updateModelConfig(Request $request, ModelConfig $modelConfig): array
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'base_url' => ['sometimes', 'required', 'url', 'max:255'],
            'api_key' => ['nullable', 'string'],
            'model' => ['sometimes', 'required', 'string', 'max:120'],
            'purpose' => ['nullable', 'string', 'max:60'],
            'prompt_cost_per_1k_tokens_cents' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'completion_cost_per_1k_tokens_cents' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'is_active' => ['boolean'],
            'options' => ['nullable', 'array'],
            'options.provider' => ['nullable', 'string', 'max:60'],
            'options.allow_user_select' => ['nullable', 'boolean'],
            'options.timeout_seconds' => ['nullable', 'integer', 'min:10', 'max:600'],
            'options.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'options.temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
        ]);

        if (array_key_exists('api_key', $validated) && blank($validated['api_key'])) {
            unset($validated['api_key']);
        }

        if (array_key_exists('options', $validated)) {
            $validated['options'] = $this->normalizedModelOptions($validated['options'] ?? [], $modelConfig->options ?? []);
        }
        unset($validated['purpose']);

        $modelConfig->update($validated);

        return ['model_config' => $modelConfig->fresh()];
    }

    public function destroyModelConfig(ModelConfig $modelConfig): array
    {
        $modelConfig->delete();

        return ['ok' => true];
    }

    private function normalizedModelOptions(array $options, array $existing = []): array
    {
        return array_merge($existing, [
            'provider' => (string) ($options['provider'] ?? $existing['provider'] ?? 'custom'),
            'allow_user_select' => (bool) ($options['allow_user_select'] ?? $existing['allow_user_select'] ?? false),
            'timeout_seconds' => (int) ($options['timeout_seconds'] ?? $existing['timeout_seconds'] ?? config('ai.http.timeout', 180)),
            'sort_order' => (int) ($options['sort_order'] ?? $existing['sort_order'] ?? 100),
            'temperature' => (float) ($options['temperature'] ?? $existing['temperature'] ?? 0.7),
        ]);
    }

    public function storeBillingPlan(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', 'in:membership,quota_pack'],
            'slug' => ['required', 'string', 'max:120', 'unique:billing_plans,slug'],
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:9999999'],
            'included_words' => ['required', 'integer', 'min:0', 'max:100000000'],
            'period_days' => ['nullable', 'integer', 'min:1', 'max:3660'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_recommended' => ['boolean'],
        ]);

        return ['billing_plan' => BillingPlan::create($validated)];
    }

    public function updateBillingPlan(Request $request, BillingPlan $billingPlan): array
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'summary' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_cents' => ['sometimes', 'integer', 'min:0', 'max:9999999'],
            'included_words' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
            'period_days' => ['nullable', 'integer', 'min:1', 'max:3660'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_recommended' => ['boolean'],
        ]);

        $billingPlan->update($validated);

        return ['billing_plan' => $billingPlan->fresh()];
    }

    public function destroyBillingPlan(BillingPlan $billingPlan): array
    {
        $billingPlan->delete();

        return ['ok' => true];
    }

    public function updateBillingSettings(Request $request): array
    {
        $validated = $request->validate([
            'free_words_per_month' => ['required', 'integer', 'min:0', 'max:10000000'],
            'overdraft_limit_words' => ['required', 'integer', 'min:0', 'max:1000000'],
            'free_quota_enabled' => ['boolean'],
            'overdraft_enabled' => ['boolean'],
        ]);

        $settings = $this->billing->settings();
        $settings->update($validated);

        return ['billing_settings' => $settings->fresh()];
    }

    public function updatePaymentGateway(Request $request, string $channel): array
    {
        $validated = $request->validate([
            'enabled' => ['boolean'],
            'display_name' => ['required', 'string', 'max:80'],
            'endpoint_url' => ['nullable', 'url', 'max:255'],
            'merchant_id' => ['nullable', 'string', 'max:120'],
            'app_id' => ['nullable', 'string', 'max:120'],
            'secret_key' => ['nullable', 'string', 'max:1000'],
            'notify_url' => ['required', 'url', 'max:255'],
            'return_url' => ['nullable', 'url', 'max:255'],
            'payment_type' => ['required', 'in:all,wechat,alipay'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        return ['payment_gateway' => $this->paymentGateways->update($channel, $validated)];
    }

    public function markOrderPaid(PaymentOrder $order): array
    {
        $order = $this->commerce->markOrderPaid($order, 'admin-manual-'.$order->id, ['source' => 'admin']);

        return ['order' => $order->fresh('user:id,name,email')];
    }

    public function adjustUserQuota(Request $request, User $user): array
    {
        $validated = $request->validate([
            'words' => ['required', 'integer', 'min:1', 'max:10000000'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $wallet = $this->billing->wallet($user);
        $wallet->pack_words_remaining += $validated['words'];
        $wallet->save();
        $this->billing->recordLedger($user, 'manual_adjustment', $validated['words'], $validated['reason'] ?? '后台人工补偿');

        return ['wallet' => $wallet->fresh('user:id,name,email')];
    }

    public function storeAnnouncement(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string'],
            'is_published' => ['boolean'],
        ]);

        return ['announcement' => Announcement::create($validated)];
    }

    public function auditProject(Request $request, NovelProject $project): array
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'max:80'],
            'reason' => ['nullable', 'string'],
        ]);

        $audit = ContentAudit::create([
            'admin_id' => $request->user()->id,
            'user_id' => $project->user_id,
            'novel_project_id' => $project->id,
            'auditable_type' => NovelProject::class,
            'auditable_id' => $project->id,
            'action' => $validated['action'],
            'reason' => $validated['reason'] ?? null,
        ]);

        return ['audit' => $audit];
    }

    public function updateSkill(Request $request, AiSkill $skill): array
    {
        $validated = $request->validate([
            'review_status' => ['sometimes', 'required', 'in:pending_review,approved,rejected,disabled'],
            'publish_status' => ['sometimes', 'required', 'in:draft,published,hidden'],
            'price_cents' => ['sometimes', 'integer', 'min:0', 'max:999999'],
            'commission_rate' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'is_recommended' => ['sometimes', 'boolean'],
            'is_official' => ['sometimes', 'boolean'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['review_status'] ?? null) === 'approved' && ! array_key_exists('publish_status', $validated)) {
            $validated['publish_status'] = 'published';
        }

        $skill->update($validated);

        return ['skill' => $skill->fresh('creator:id,name,email')];
    }

    public function updatePayout(Request $request, PayoutRequest $payoutRequest): array
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,paid,rejected'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $payoutRequest->update($validated + [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return ['payout_request' => $payoutRequest->fresh('user:id,name,email')];
    }
}
