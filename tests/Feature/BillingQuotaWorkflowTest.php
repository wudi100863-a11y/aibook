<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use App\Models\NovelProject;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\OpenAiCompatibleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class BillingQuotaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_success_consumes_generated_words_and_writes_ledger(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'quota-success@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '额度扣除测试']);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')->once()->andReturn([
                'content' => '这是一次成功生成的正文。',
                'model' => 'test-model',
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20, 'total_tokens' => 30],
            ]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写一段',
        ])->assertOk()->assertJsonPath('job.status', 'succeeded');

        $this->assertDatabaseHas('quota_ledgers', [
            'user_id' => $user->id,
            'source' => 'consumption',
            'direction' => 'debit',
        ]);
        $this->assertDatabaseHas('ai_generation_jobs', [
            'user_id' => $user->id,
            'status' => 'succeeded',
        ]);
    }

    public function test_failed_ai_job_refunds_reserved_words(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'quota-failure@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '额度退款测试']);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')->once()->andThrow(new RuntimeException('模型超时'));
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写一段',
        ])->assertOk()->assertJsonPath('job.status', 'failed');

        $this->assertDatabaseHas('quota_ledgers', [
            'user_id' => $user->id,
            'source' => 'refund',
            'direction' => 'credit',
        ]);
    }

    public function test_paid_quota_pack_callback_grants_permanent_words_idempotently(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'quota-pack@example.com', 'password' => 'password']);
        $plan = BillingPlan::create([
            'type' => 'quota_pack',
            'slug' => 'test-pack',
            'name' => '测试额度包',
            'summary' => '补充额度',
            'price_cents' => 1000,
            'included_words' => 50000,
            'is_active' => true,
        ]);
        $order = PaymentOrder::create([
            'order_no' => 'BILLTEST001',
            'user_id' => $user->id,
            'payable_type' => BillingPlan::class,
            'payable_id' => $plan->id,
            'channel' => 'wechat',
            'amount_cents' => 1000,
            'status' => 'pending',
        ]);

        $payload = ['order_no' => $order->order_no, 'status' => 'paid', 'provider_trade_no' => 'wx-bill-1'];
        $this->postJson('/api/payments/wechat/notify', $payload)->assertOk();
        $this->postJson('/api/payments/wechat/notify', $payload)->assertOk();

        $this->assertDatabaseHas('user_quota_wallets', [
            'user_id' => $user->id,
            'pack_words_remaining' => 50000,
        ]);
    }
}
