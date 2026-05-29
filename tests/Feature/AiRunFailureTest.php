<?php

namespace Tests\Feature;

use App\Models\AiGenerationJob;
use App\Models\ModelConfig;
use App\Models\NovelProject;
use App\Models\User;
use App\Services\OpenAiCompatibleClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AiRunFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_ai_run_is_returned_as_visible_chat_message(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'ai-failure@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '异常提示测试',
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andThrow(new RuntimeException('模型服务超时'));
        });

        $response = $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '继续写下一段',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job.status', 'failed');

        $this->assertDatabaseHas('ai_messages', [
            'role' => 'assistant',
            'metadata->status' => 'failed',
        ]);
        $this->assertDatabaseHas('ai_generation_jobs', [
            'status' => 'failed',
            'error_message' => '当前模型生成失败，额度已退回。请切换其他模型后重试。',
        ]);

        $job = AiGenerationJob::firstOrFail();
        $messages = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->json('messages');

        $assistant = collect($messages)->firstWhere('role', 'assistant');
        $this->assertSame('当前模型生成失败，额度已退回。请切换其他模型后重试。', $assistant['content']);
        $this->assertStringNotContainsString('模型服务超时', $assistant['content']);
    }

    public function test_successful_ai_run_with_actions_only_returns_visible_fallback_message(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'ai-actions-only@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '动作兜底测试',
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andReturn([
                    'content' => <<<'JSON'
```json
{
  "workspace_actions": [
    {
      "type": "create_candidate",
      "payload": {"title": "第二章候选", "content": "第二章正文内容。", "task_type": "draft"}
    }
  ]
}
```
JSON,
                    'model' => 'test-model',
                    'usage' => [],
                ]);
        });

        $response = $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写第二章',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job.status', 'succeeded');

        $job = AiGenerationJob::firstOrFail();
        $messages = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->json('messages');

        $this->assertStringContainsString('已生成候选稿', $messages[1]['content']);
        $this->assertSame('第二章候选', $messages[1]['metadata']['candidates'][0]['title']);
        $this->assertSame('第二章正文内容。', $messages[1]['metadata']['candidates'][0]['content']);
        $this->assertSame('pending', $messages[1]['metadata']['candidates'][0]['status']);
        $this->assertDatabaseHas('draft_candidates', [
            'novel_project_id' => $project->id,
            'title' => '第二章候选',
            'status' => 'pending',
        ]);
    }

    public function test_successful_ai_run_with_empty_content_returns_failure_message(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'ai-empty@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '空回复测试',
        ]);

        $this->mock(OpenAiCompatibleClient::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andReturn([
                    'content' => '',
                    'model' => 'test-model',
                    'usage' => [],
                ]);
        });

        $response = $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写第二章',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job.status', 'failed');

        $this->assertDatabaseHas('ai_messages', [
            'role' => 'assistant',
            'metadata->status' => 'failed',
        ]);
    }

    public function test_chat_chapter_draft_plain_text_is_wrapped_as_bound_candidate(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'plain-chat-candidate@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Plain Chat Candidate',
        ]);

        $project->chapters()->create([
            'title' => 'Chapter 1',
            'position' => 1,
            'content' => 'Accepted previous chapter.',
            'word_count' => 3,
        ]);
        $project->chapters()->create([
            'title' => 'Chapter 2',
            'position' => 2,
            'content' => 'Accepted second chapter.',
            'word_count' => 3,
        ]);

        $model = ModelConfig::create([
            'name' => 'Test Chat Model',
            'base_url' => 'http://example.test/v1',
            'api_key' => 'test-key',
            'model' => 'test-chat-model',
            'purpose' => 'general',
            'is_active' => true,
            'options' => ['provider' => 'test', 'allow_user_select' => true],
        ]);

        $plainDraft = <<<'TEXT'
I will write chapter three now.

Chapter 3 task sheet
Goal: Continue from the observation room.

Chapter 3 draft
Lin enters the observation room and finds another missing person inside.
The door seals behind him, and the countdown changes from ten minutes to thirty.
He keeps the key instead of surrendering it, triggering a higher-level access check.
TEXT;

        $this->mock(OpenAiCompatibleClient::class, function ($mock) use ($plainDraft): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andReturn([
                    'content' => $plainDraft,
                    'model' => 'test-chat-model',
                    'model_config_id' => null,
                    'usage' => [],
                ]);
        });

        $response = $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写第三章',
            'model_config_id' => $model->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('job.status', 'succeeded');

        $chapter = $project->chapters()->where('position', 3)->first();
        $this->assertNotNull($chapter);
        $this->assertSame('', (string) $chapter->content);

        $this->assertDatabaseHas('draft_candidates', [
            'novel_project_id' => $project->id,
            'chapter_id' => $chapter->id,
            'status' => 'pending',
            'task_type' => 'draft',
            'content' => $plainDraft,
        ]);

        $job = AiGenerationJob::firstOrFail();
        $messages = $this->actingAs($user)->getJson("/api/ai-jobs/{$job->id}")
            ->assertOk()
            ->json('messages');

        $assistant = collect($messages)->firstWhere('role', 'assistant');
        $this->assertSame($chapter->id, $assistant['metadata']['candidates'][0]['chapter_id']);
        $this->assertSame('pending', $assistant['metadata']['candidates'][0]['status']);
        $this->assertStringContainsString('Chapter 3 draft', $assistant['content']);
    }
}
