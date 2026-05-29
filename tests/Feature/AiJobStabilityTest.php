<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiGenerationJob;
use App\Models\AiMessage;
use App\Models\NovelProject;
use App\Models\User;
use App\Jobs\ProcessAiGenerationJob;
use App\Services\AiJobFailureService;
use App\Services\BillingService;
use App\Services\OpenAiCompatibleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiJobStabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_call_logs_metadata_column_patch_migration_is_safe_for_existing_databases(): void
    {
        Schema::dropIfExists('ai_call_logs');
        Schema::create('ai_call_logs', function (Blueprint $table): void {
            $table->id();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_05_27_030000_add_metadata_to_ai_call_logs_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('ai_call_logs', 'metadata'));
    }

    public function test_stale_ai_jobs_are_failed_refunded_and_visible_to_user(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'stale-ai@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '过期任务测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $billing = app(BillingService::class);
        $before = $billing->summary($user)['available_words'];

        $job = AiGenerationJob::create([
            'job_no' => 'JOBSTALE001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'queued',
            'reserved_words' => 100,
            'queued_at' => now()->subMinutes(20),
        ]);
        $billing->reserveForJob($user, 100, $job);

        $this->artisan('ai-jobs:expire-stale', ['--minutes' => 10])
            ->assertExitCode(0);

        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $job->id,
            'status' => 'failed',
            'consumed_words' => 0,
            'error_message' => 'AI 队列等待超时，额度已退回。请稍后重试或联系管理员。',
        ]);
        $this->assertDatabaseHas('ai_messages', [
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'AI 队列等待超时，额度已退回。请稍后重试或联系管理员。',
            'metadata->status' => 'failed',
        ]);
        $this->assertDatabaseHas('quota_ledgers', [
            'user_id' => $user->id,
            'ai_generation_job_id' => $job->id,
            'source' => 'refund',
            'direction' => 'credit',
            'words_delta' => 100,
        ]);

        $this->assertSame($before, $billing->summary($user)['available_words']);
    }

    public function test_queued_and_running_stale_jobs_show_different_visible_messages(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'stale-phase-ai@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '过期阶段测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $queued = AiGenerationJob::create([
            'job_no' => 'JOBSTALEQUEUED001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '排队过期',
            'status' => 'queued',
            'reserved_words' => 100,
            'queued_at' => now()->subMinutes(20),
        ]);
        $running = AiGenerationJob::create([
            'job_no' => 'JOBSTALERUNNING001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '运行过期',
            'status' => 'running',
            'reserved_words' => 100,
            'queued_at' => now()->subMinutes(20),
            'started_at' => now()->subMinutes(20),
        ]);

        $billing = app(BillingService::class);
        $billing->reserveForJob($user, 100, $queued);
        $billing->reserveForJob($user, 100, $running);

        $this->artisan('ai-jobs:expire-stale', ['--minutes' => 10])
            ->assertExitCode(0);

        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $queued->id,
            'status' => 'failed',
            'error_message' => 'AI 队列等待超时，额度已退回。请稍后重试或联系管理员。',
        ]);
        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $running->id,
            'status' => 'failed',
            'error_message' => 'AI 模型生成超时，额度已退回。请稍后重试或切换模型。',
        ]);
    }

    public function test_ai_job_response_exposes_phase_and_timing_payload(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'phase-payload@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '阶段展示测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);
        $job = AiGenerationJob::create([
            'job_no' => 'JOBPHASE001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'queued',
            'phase' => 'waiting_worker',
            'phase_message' => '等待队列处理',
            'context_chars' => 3210,
            'history_chars' => 210,
            'total_input_chars' => 3420,
            'queued_at' => now()->subSeconds(12),
        ]);

        $response = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->assertJsonPath('job.phase', 'waiting_worker')
            ->assertJsonPath('job.phase_message', '等待队列处理')
            ->assertJsonPath('job.context_chars', 3210)
            ->assertJsonPath('job.run_seconds', 0)
            ->assertJsonPath('job.model_elapsed_ms', 0);

        $this->assertGreaterThanOrEqual(12, $response->json('job.queue_wait_seconds'));
    }

    public function test_failed_job_response_hides_internal_error_details_from_user(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'hidden-error@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '错误脱敏测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);
        $message = AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'AI 生成失败，额度已退回。请稍后重试或联系管理员。',
            'metadata' => ['status' => 'failed'],
        ]);

        $job = AiGenerationJob::create([
            'job_no' => 'JOBHIDDEN001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'failed',
            'reserved_words' => 100,
            'error_message' => 'AI 生成失败，额度已退回。请稍后重试或联系管理员。',
            'assistant_message_id' => $message->id,
            'finished_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->json();

        $assistant = collect($response['messages'])->firstWhere('role', 'assistant');

        $this->assertSame('AI 生成失败，额度已退回。请稍后重试或联系管理员。', $response['job']['error_message']);
        $this->assertSame('AI 生成失败，额度已退回。请稍后重试或联系管理员。', $assistant['content']);
        $this->assertStringNotContainsString('SQLSTATE', $assistant['content']);
        $this->assertStringNotContainsString('database.sqlite', $assistant['content']);
    }

    public function test_legacy_failed_job_response_is_sanitized_for_user(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'legacy-hidden-error@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '旧错误脱敏测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);
        AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'SQLSTATE[HY000]: database.sqlite leaked',
            'metadata' => ['status' => 'failed', 'job_no' => 'JOBLEGACY001'],
        ]);

        $job = AiGenerationJob::create([
            'job_no' => 'JOBLEGACY001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'failed',
            'reserved_words' => 100,
            'error_message' => 'SQLSTATE[HY000]: General error: database.sqlite leaked',
            'finished_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->json();

        $assistant = collect($response['messages'])->firstWhere('role', 'assistant');

        $this->assertSame('AI 生成失败，额度已退回。请稍后重试或联系管理员。', $response['job']['error_message']);
        $this->assertSame('AI 生成失败，额度已退回。请稍后重试或联系管理员。', $assistant['content']);
        $this->assertStringNotContainsString('SQLSTATE', $response['job']['error_message']);
        $this->assertStringNotContainsString('database.sqlite', $assistant['content']);
    }

    public function test_ai_job_failure_is_idempotent_and_does_not_refund_twice(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'idempotent-failure@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '重复失败测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $billing = app(BillingService::class);
        $before = $billing->summary($user)['available_words'];
        $job = AiGenerationJob::create([
            'job_no' => 'JOBIDEMP001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '写一段测试内容',
            'status' => 'running',
            'reserved_words' => 100,
            'queued_at' => now()->subMinutes(3),
            'started_at' => now()->subMinutes(2),
        ]);
        $billing->reserveForJob($user, 100, $job);

        $failures = app(AiJobFailureService::class);
        $failures->fail($job->fresh(), 'SQLSTATE[HY000]: database.sqlite leaked');
        $failures->fail($job->fresh(), 'SQLSTATE[HY000]: database.sqlite leaked');

        $this->assertSame($before, $billing->summary($user)['available_words']);
        $this->assertSame(1, AiMessage::where('ai_conversation_id', $conversation->id)->where('role', 'assistant')->count());
        $this->assertDatabaseCount('quota_ledgers', 1);
        $this->assertDatabaseHas('quota_ledgers', [
            'user_id' => $user->id,
            'ai_generation_job_id' => $job->id,
            'source' => 'refund',
            'words_delta' => 100,
        ]);
    }

    public function test_worker_skips_jobs_that_were_already_failed_by_stale_guard(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'skip-failed-job@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '跳过失败任务测试',
        ]);
        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $job = AiGenerationJob::create([
            'job_no' => 'JOBSKIPFAILED001',
            'user_id' => $user->id,
            'novel_project_id' => $project->id,
            'ai_conversation_id' => $conversation->id,
            'task_type' => 'chat',
            'instruction' => '这条任务已经被兜底失败。',
            'status' => 'failed',
            'reserved_words' => 100,
            'error_message' => 'AI 任务处理超时，额度已退回，请稍后重试。',
            'queued_at' => now()->subMinutes(20),
            'finished_at' => now(),
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldNotReceive('chat');
        });

        ProcessAiGenerationJob::dispatchSync($job->id);

        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $job->id,
            'status' => 'failed',
            'error_message' => 'AI 任务处理超时，额度已退回，请稍后重试。',
            'assistant_message_id' => null,
        ]);
        $this->assertDatabaseMissing('ai_messages', [
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
    }
}
