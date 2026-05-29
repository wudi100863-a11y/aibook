<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AiConversation;
use App\Models\AiGenerationJob;
use App\Models\BillingPlan;
use App\Models\DraftCandidate;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_invitation_and_model_config(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $this->postJson('/api/admin/invitations', [
            'label' => '第一批作者',
        ])->assertOk()->assertJsonStructure(['invitation_code' => ['code']]);

        $this->postJson('/api/admin/model-configs', [
            'name' => '五猫',
            'base_url' => 'https://api.wucat.cc/v1',
            'api_key' => 'secret',
            'model' => 'gpt-compatible',
            'purpose' => 'general',
            'is_active' => true,
        ])->assertOk();

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.users', 1)
            ->assertJsonStructure(['workflow_stats' => ['projects', 'stuck_projects']])
            ->assertJsonStructure(['stale_ai_jobs_count']);
    }

    public function test_admin_can_toggle_model_visibility_for_workspace_selection(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'model-toggle-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $model = ModelConfig::create([
            'name' => 'DeepSeek V3',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => 'secret',
            'model' => 'deepseek-chat',
            'purpose' => 'general',
            'is_active' => true,
            'options' => [
                'provider' => 'deepseek',
                'allow_user_select' => true,
                'timeout_seconds' => 180,
                'sort_order' => 10,
            ],
        ]);

        $selectableNames = collect($this->actingAs($admin)
            ->getJson('/api/ai-models/selectable')
            ->assertOk()
            ->json('models'))
            ->pluck('name');

        $this->assertTrue($selectableNames->contains('DeepSeek V3'));

        $this->actingAs($admin)
            ->patchJson("/api/admin/model-configs/{$model->id}", [
                'is_active' => false,
                'options' => [
                    'provider' => 'deepseek',
                    'allow_user_select' => true,
                    'timeout_seconds' => 180,
                    'sort_order' => 10,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('model_config.is_active', false);

        $selectableNames = collect($this->getJson('/api/ai-models/selectable')
            ->assertOk()
            ->json('models'))
            ->pluck('name');

        $this->assertFalse($selectableNames->contains('DeepSeek V3'));

        $this->patchJson("/api/admin/model-configs/{$model->id}", [
            'is_active' => true,
            'options' => [
                'provider' => 'deepseek',
                'allow_user_select' => false,
                'timeout_seconds' => 180,
                'sort_order' => 10,
            ],
        ])->assertOk();

        $selectableNames = collect($this->getJson('/api/ai-models/selectable')
            ->assertOk()
            ->json('models'))
            ->pluck('name');

        $this->assertFalse($selectableNames->contains('DeepSeek V3'));
    }

    public function test_admin_can_delete_model_config_and_remove_it_from_workspace_selection(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'model-delete-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $model = ModelConfig::create([
            'name' => 'MiniMax Text',
            'base_url' => 'https://api.minimax.chat/v1',
            'api_key' => 'secret',
            'model' => 'minimax-text-01',
            'purpose' => 'general',
            'is_active' => true,
            'options' => [
                'provider' => 'minimax',
                'allow_user_select' => true,
                'timeout_seconds' => 180,
                'sort_order' => 20,
            ],
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/model-configs/{$model->id}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('model_configs', ['id' => $model->id]);

        $selectableNames = collect($this->getJson('/api/ai-models/selectable')
            ->assertOk()
            ->json('models'))
            ->pluck('name');

        $this->assertFalse($selectableNames->contains('MiniMax Text'));
    }

    public function test_admin_can_configure_managed_payment_gateway(): void
    {
        Storage::fake('local');

        $admin = User::create([
            'name' => '管理员',
            'email' => 'payment-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->patchJson('/api/admin/payment-gateways/yipay', [
                'enabled' => true,
                'display_name' => '易支付',
                'endpoint_url' => 'https://pay.example.com/submit.php',
                'merchant_id' => '10001',
                'app_id' => 'app-10001',
                'secret_key' => 'super-secret',
                'notify_url' => 'https://example.com/api/payments/yipay/notify',
                'return_url' => 'https://example.com/user',
                'payment_type' => 'all',
                'sort_order' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('payment_gateway.channel', 'yipay')
            ->assertJsonPath('payment_gateway.enabled', true)
            ->assertJsonPath('payment_gateway.secret_key', '')
            ->assertJsonPath('payment_gateway.secret_configured', true);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('payment_gateways.0.channel', 'yipay')
            ->assertJsonPath('payment_gateways.0.secret_configured', true);
    }

    public function test_enabled_managed_payment_gateway_can_create_billing_order(): void
    {
        Storage::fake('local');

        $admin = User::create([
            'name' => '管理员',
            'email' => 'payment-order-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $plan = BillingPlan::create([
            'type' => 'quota_pack',
            'slug' => 'managed-gateway-pack',
            'name' => '支付接口测试包',
            'summary' => '补充额度',
            'price_cents' => 1000,
            'included_words' => 50000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->patchJson('/api/admin/payment-gateways/codepay', [
            'enabled' => true,
            'display_name' => '码支付',
            'endpoint_url' => 'https://codepay.example.com/submit',
            'merchant_id' => 'codepay-merchant',
            'app_id' => '',
            'secret_key' => '',
            'notify_url' => 'https://example.com/api/payments/codepay/notify',
            'return_url' => 'https://example.com/user',
            'payment_type' => 'all',
            'sort_order' => 20,
        ])->assertOk();

        $this->postJson('/api/billing/quota-pack-orders', [
            'plan_id' => $plan->id,
            'channel' => 'codepay',
        ])
            ->assertOk()
            ->assertJsonPath('order.channel', 'codepay')
            ->assertJsonPath('payment.gateway.name', '码支付');
    }

    public function test_admin_can_delete_billing_plan(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'billing-delete-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $plan = BillingPlan::create([
            'type' => 'membership',
            'slug' => 'delete-me-plan',
            'name' => '待删除套餐',
            'summary' => '测试删除',
            'price_cents' => 1000,
            'included_words' => 100000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/billing-plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('billing_plans', ['id' => $plan->id]);
    }

    public function test_admin_dashboard_includes_workflow_health(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'workflow-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $project = NovelProject::create([
            'user_id' => $admin->id,
            'title' => '三国',
        ]);

        $chapter = $project->chapters()->create(['title' => '第一章']);

        $this->actingAs($admin)->patchJson("/api/projects/{$project->id}/chapters/{$chapter->id}/workflow/three_options", [
            'status' => 'blocked',
        ])->assertOk();

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('workflow_stats.stuck_projects', 1)
            ->assertJsonPath('workflow_stats.projects.0.blocked_steps', 1);
    }

    public function test_admin_dashboard_includes_stale_ai_job_count(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'stale-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $project = NovelProject::create([
            'user_id' => $admin->id,
            'title' => '卡住任务项目',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $admin->id,
            'title' => '创作会话',
        ]);

        AiGenerationJob::create([
            'job_no' => 'JOBSTALEDASH001',
            'user_id' => $admin->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'queued',
            'queued_at' => now()->subMinutes(15),
        ]);

        $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stale_ai_jobs_count', 1)
            ->assertJsonPath('stats.stale_ai_jobs', 1);
    }

    public function test_admin_dashboard_includes_queue_and_model_health(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'queue-health-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $project = NovelProject::create([
            'user_id' => $admin->id,
            'title' => '队列健康项目',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $admin->id,
            'title' => '创作会话',
        ]);

        AiGenerationJob::create([
            'job_no' => 'JOBQUEUEHEALTH001',
            'user_id' => $admin->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'queued',
            'queued_at' => now()->subSeconds(45),
        ]);

        $response = $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('queue_health.pending_jobs', 1)
            ->assertJsonStructure(['model_health', 'slow_ai_jobs', 'stale_ai_jobs']);

        $this->assertGreaterThanOrEqual(45, $response->json('queue_health.oldest_wait_seconds'));
    }

    public function test_admin_dashboard_includes_ten_chapter_pressure_metrics(): void
    {
        $admin = User::create([
            'name' => '管理员',
            'email' => 'ten-guide-admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $project = NovelProject::create([
            'user_id' => $admin->id,
            'title' => '十章压力项目',
            'target_words' => 100000,
        ]);

        $first = $project->chapters()->create([
            'title' => '第一章 火种',
            'position' => 1,
            'content' => str_repeat('正文', 30),
        ]);
        $second = $project->chapters()->create([
            'title' => '第二章 入局',
            'position' => 2,
            'content' => '',
        ]);

        DraftCandidate::create([
            'novel_project_id' => $project->id,
            'chapter_id' => $first->id,
            'user_id' => $admin->id,
            'task_type' => 'draft',
            'title' => '第一章候选稿',
            'content' => '已采纳候选稿',
            'status' => 'accepted',
        ]);
        DraftCandidate::create([
            'novel_project_id' => $project->id,
            'chapter_id' => $second->id,
            'user_id' => $admin->id,
            'task_type' => 'draft',
            'title' => '第二章候选稿',
            'content' => '待采纳候选稿',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('ten_chapter_stats.projects.0.current_chapter_index', 2)
            ->assertJsonPath('ten_chapter_stats.projects.0.pending_candidates_count', 1)
            ->assertJsonPath('ten_chapter_stats.projects.0.completed_chapters', 1)
            ->assertJsonPath('ten_chapter_stats.candidate_acceptance_rate', 50);
    }
}
