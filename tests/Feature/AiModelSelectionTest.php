<?php

namespace Tests\Feature;

use App\Jobs\ProcessAiGenerationJob;
use App\Models\AiCallLog;
use App\Models\AiGenerationJob;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use App\Models\User;
use App\Services\AiJobService;
use App\Services\OpenAiCompatibleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AiModelSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_selectable_models_only_expose_active_user_selectable_models_without_api_key(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'models@example.com', 'password' => 'password']);
        $selectable = ModelConfig::create([
            'name' => 'DeepSeek V3',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => 'secret-key',
            'model' => 'deepseek-chat',
            'purpose' => 'general',
            'is_active' => true,
            'options' => [
                'provider' => 'deepseek',
                'allow_user_select' => true,
                'sort_order' => 10,
            ],
        ]);
        ModelConfig::create([
            'name' => 'Hidden Internal Model',
            'base_url' => 'https://internal.example.com/v1',
            'api_key' => 'hidden-secret',
            'model' => 'hidden-model',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'internal', 'allow_user_select' => false],
        ]);
        AiCallLog::create([
            'user_id' => $user->id,
            'model_config_id' => $selectable->id,
            'task_type' => 'chat',
            'model' => 'deepseek-chat',
            'input_chars' => 100,
            'output_chars' => 50,
            'duration_ms' => 1200,
            'succeeded' => true,
        ]);

        $response = $this->actingAs($user)->getJson('/api/ai-models/selectable')
            ->assertOk()
            ->assertJsonCount(1, 'models')
            ->assertJsonPath('models.0.name', 'DeepSeek V3')
            ->assertJsonPath('models.0.provider', 'deepseek')
            ->assertJsonPath('models.0.success_rate', 100)
            ->assertJsonPath('models.0.average_duration_ms', 1200);

        $this->assertArrayNotHasKey('api_key', $response->json('models.0'));
    }

    public function test_ai_run_requires_selectable_model_and_records_requested_model(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'selected-model@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '模型直选测试']);
        $model = ModelConfig::create([
            'name' => 'Kimi K2',
            'base_url' => 'https://api.moonshot.cn/v1',
            'api_key' => 'secret-key',
            'model' => 'kimi-k2',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'kimi', 'allow_user_select' => true],
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock) use ($model): void {
            $mock->shouldReceive('chat')
                ->once()
                ->withArgs(fn ($user, $project, $taskType, $messages, $selectedModel) => $selectedModel?->is($model))
                ->andReturn([
                    'content' => '这是指定模型生成的回复。',
                    'model' => 'kimi-k2',
                    'model_config_id' => $model->id,
                    'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20, 'total_tokens' => 30],
                ]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '用这个模型写一段。',
            'model_config_id' => $model->id,
        ])->assertOk()->assertJsonPath('job.status', 'succeeded');

        $this->assertDatabaseHas('ai_generation_jobs', [
            'user_id' => $user->id,
            'requested_model_config_id' => $model->id,
            'model_config_id' => $model->id,
            'model' => 'kimi-k2',
            'status' => 'succeeded',
        ]);
    }

    public function test_ai_run_rejects_unselectable_model_before_creating_job(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'unselectable-model@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '不可选模型测试']);
        $model = ModelConfig::create([
            'name' => 'Internal Only',
            'base_url' => 'https://internal.example.com/v1',
            'api_key' => 'secret-key',
            'model' => 'internal-only',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'internal', 'allow_user_select' => false],
        ]);

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '尝试使用不可选模型。',
            'model_config_id' => $model->id,
        ])->assertStatus(422)
            ->assertJsonPath('message', '该模型当前不可用于本次生成，请切换其他模型。');

        $this->assertDatabaseCount('ai_generation_jobs', 0);
    }

    public function test_selectable_model_can_run_any_ai_task_without_purpose_matching(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'any-task-model@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '模型不区分用途测试']);
        $model = ModelConfig::create([
            'name' => '通用模型',
            'base_url' => 'https://api.example.com/v1',
            'api_key' => 'secret-key',
            'model' => 'universal-model',
            'purpose' => 'legacy-only',
            'is_active' => true,
            'options' => ['provider' => 'custom', 'allow_user_select' => true],
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock) use ($model): void {
            $mock->shouldReceive('chat')
                ->once()
                ->withArgs(fn ($user, $project, $taskType, $messages, $selectedModel) => $taskType === 'draft' && $selectedModel?->is($model))
                ->andReturn([
                    'content' => '这是不按用途区分生成的候选稿。',
                    'model' => 'universal-model',
                    'model_config_id' => $model->id,
                    'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20, 'total_tokens' => 30],
                ]);
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'draft',
            'instruction' => '直接写一段候选稿。',
            'model_config_id' => $model->id,
        ])->assertOk()->assertJsonPath('job.status', 'succeeded');

        $this->assertDatabaseHas('ai_generation_jobs', [
            'requested_model_config_id' => $model->id,
            'task_type' => 'draft',
            'status' => 'succeeded',
        ]);
    }

    public function test_selected_model_failure_uses_switch_model_message_and_refunds_quota(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'selected-model-failed@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '指定模型失败测试']);
        $model = ModelConfig::create([
            'name' => 'MiniMax Text',
            'base_url' => 'https://api.minimax.chat/v1',
            'api_key' => 'secret-key',
            'model' => 'minimax-text-01',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'minimax', 'allow_user_select' => true],
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andThrow(new RuntimeException('provider timeout'));
        });

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '这次会失败。',
            'model_config_id' => $model->id,
        ])->assertOk()->assertJsonPath('job.status', 'failed');

        $this->assertDatabaseHas('ai_generation_jobs', [
            'requested_model_config_id' => $model->id,
            'status' => 'failed',
            'error_message' => '当前模型生成失败，额度已退回。请切换其他模型后重试。',
        ]);
        $this->assertDatabaseHas('ai_messages', [
            'role' => 'assistant',
            'content' => '当前模型生成失败，额度已退回。请切换其他模型后重试。',
            'metadata->status' => 'failed',
        ]);
    }

    public function test_disabled_requested_model_fails_without_fallback(): void
    {
        $user = User::create(['name' => '作者', 'email' => 'disabled-model@example.com', 'password' => 'password']);
        $project = NovelProject::create(['user_id' => $user->id, 'title' => '模型停用测试']);
        $model = ModelConfig::create([
            'name' => 'DeepSeek V3',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => 'secret-key',
            'model' => 'deepseek-chat',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'deepseek', 'allow_user_select' => true],
        ]);

        /** @var AiJobService $jobs */
        $jobs = app(AiJobService::class);
        $job = $jobs->createJob($user, $project, [
            'task_type' => 'chat',
            'instruction' => '模型排队后被停用。',
            'model_config_id' => $model->id,
        ]);
        $jobs->appendUserMessage($job);
        $model->update(['is_active' => false]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')->never();
        });

        app()->call([new ProcessAiGenerationJob($job->id), 'handle']);

        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $job->id,
            'requested_model_config_id' => $model->id,
            'status' => 'failed',
            'error_message' => '当前模型生成失败，额度已退回。请切换其他模型后重试。',
        ]);
        $this->assertDatabaseMissing('ai_call_logs', [
            'novel_project_id' => $project->id,
        ]);
    }
}
