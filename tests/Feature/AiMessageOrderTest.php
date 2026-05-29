<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\NovelProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiMessageOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_messages_are_returned_user_then_assistant_by_id(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'writer@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '三国',
        ]);

        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $conversation->messages()->create(['role' => 'user', 'content' => '我要写三国评书']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => '我们先确定主角。']);

        $response = $this->actingAs($user)->getJson("/api/projects/{$project->id}");

        $response->assertOk();
        $this->assertSame('user', $response->json('ai_messages.0.role'));
        $this->assertSame('assistant', $response->json('ai_messages.1.role'));
    }

    public function test_ai_messages_endpoint_returns_recent_project_conversation(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'messages@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '三国',
        ]);

        $conversation = AiConversation::create([
            'novel_project_id' => $project->id,
            'user_id' => $user->id,
            'title' => '创作会话',
        ]);

        $conversation->messages()->create(['role' => 'user', 'content' => '写第二章']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => '第二章可以从白狼山夜色写起。']);

        $response = $this->actingAs($user)->getJson("/api/projects/{$project->id}/ai/messages");

        $response->assertOk()
            ->assertJsonPath('messages.0.role', 'user')
            ->assertJsonPath('messages.1.role', 'assistant')
            ->assertJsonPath('messages.1.content', '第二章可以从白狼山夜色写起。');
    }

    public function test_ai_run_creates_missing_requested_chapter_shell(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'ai-run-chapter-shell@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $project->chapters()->create([
            'title' => 'Chapter 1',
            'position' => 1,
            'content' => 'Opening chapter.',
            'word_count' => 2,
        ]);

        $response = $this->actingAs($user)->postJson("/api/projects/{$project->id}/ai/run", [
            'task_type' => 'chat',
            'instruction' => '写第二章',
            'model_config_id' => 1,
        ]);

        $response->assertOk();
        $chapter = $project->chapters()->where('position', 2)->first();

        $this->assertNotNull($chapter);
        $this->assertSame('', (string) $chapter->content);
        $this->assertDatabaseHas('ai_generation_jobs', [
            'id' => $response->json('job_id'),
            'chapter_id' => $chapter->id,
        ]);
    }
}
