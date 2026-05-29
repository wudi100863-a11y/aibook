<?php

namespace Tests\Feature;

use App\Models\DraftCandidate;
use App\Models\NovelProject;
use App\Models\User;
use App\Services\AiJobService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_writer_can_create_project_knowledge_chapter_and_accept_candidate(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'writer@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '星河长夜',
            'genre' => '玄幻',
            'premise' => '少年在星河废墟中寻找失落王朝。',
        ])->assertOk()->json('project.id');

        $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '林夜',
            'summary' => '主角，目标是找到失踪的姐姐。',
        ])->assertOk();

        $nodeId = $this->postJson("/api/projects/{$projectId}/story-nodes", [
            'type' => 'beat',
            'title' => '废墟初遇',
            'goal' => '制造主角与敌人的第一次冲突。',
        ])->assertOk()->json('node.id');

        $chapterId = $this->postJson("/api/projects/{$projectId}/chapters", [
            'story_node_id' => $nodeId,
            'title' => '第一章 废墟来客',
        ])->assertOk()->json('chapter.id');

        $candidate = DraftCandidate::create([
            'novel_project_id' => $projectId,
            'chapter_id' => $chapterId,
            'story_node_id' => $nodeId,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => '正文候选',
            'content' => '林夜踏入星河废墟，听见姐姐留下的铃声。',
            'status' => 'pending',
        ]);

        $this->postJson("/api/projects/{$projectId}/draft-candidates/{$candidate->id}/accept")
            ->assertOk()
            ->assertJsonPath('chapter.word_count', 17);

        $this->assertDatabaseHas('draft_candidates', [
            'id' => $candidate->id,
            'status' => 'accepted',
        ]);
    }

    public function test_writer_can_discard_candidate_without_changing_chapter(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'discard@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '候选稿测试',
        ])->assertOk()->json('project.id');

        $chapterId = $this->postJson("/api/projects/{$projectId}/chapters", [
            'title' => '第一章',
            'content' => '原正文',
        ])->assertOk()->json('chapter.id');

        $candidate = DraftCandidate::create([
            'novel_project_id' => $projectId,
            'chapter_id' => $chapterId,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => '不采用候选',
            'content' => '这段不应该写入正文。',
            'status' => 'pending',
        ]);

        $this->postJson("/api/projects/{$projectId}/draft-candidates/{$candidate->id}/discard")
            ->assertOk()
            ->assertJsonPath('candidate.status', 'discarded');

        $this->assertDatabaseHas('chapters', [
            'id' => $chapterId,
            'content' => '原正文',
        ]);
    }

    public function test_project_workspace_returns_candidate_chapter_context(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'candidate-context@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '候选稿章节归属测试',
        ])->assertOk()->json('project.id');

        $chapterId = $this->postJson("/api/projects/{$projectId}/chapters", [
            'title' => '第二章 入局',
        ])->assertOk()->json('chapter.id');

        DraftCandidate::create([
            'novel_project_id' => $projectId,
            'chapter_id' => $chapterId,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => '第二章候选稿',
            'content' => '这段候选稿应该显示所属章节。',
            'status' => 'pending',
        ]);

        $this->getJson("/api/projects/{$projectId}")
            ->assertOk()
            ->assertJsonPath('draft_candidates.0.chapter.title', '第二章 入局');
    }

    public function test_writer_can_export_large_project_as_txt(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'export-large@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '长篇导出测试',
        ])->assertOk()->json('project.id');

        $content = str_repeat('霜港夜潮里林砚沿街巡灯沈照夜追查旧城契约。', 1000).'终章钩子';

        $this->postJson("/api/projects/{$projectId}/chapters", [
            'title' => '第一章 霜港无眠',
            'content' => $content,
        ])->assertOk();

        $response = $this->get("/api/projects/{$projectId}/export/txt");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $exported = $response->getContent();
        $this->assertStringContainsString('长篇导出测试', $exported);
        $this->assertStringContainsString('第一章 霜港无眠', $exported);
        $this->assertStringContainsString('终章钩子', $exported);
    }

    public function test_writer_can_delete_own_world_item(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'delete-item@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '资料删除测试',
        ])->assertOk()->json('project.id');

        $itemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '临时人物',
            'summary' => '用于验证删除入口。',
        ])->assertOk()->json('item.id');

        $this->deleteJson("/api/projects/{$projectId}/world-items/{$itemId}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('world_items', ['id' => $itemId]);
    }

    public function test_writer_can_update_own_world_item(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'edit-item@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '资料编辑测试',
        ])->assertOk()->json('project.id');

        $itemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '旧人物摘要。',
        ])->assertOk()->json('item.id');

        $this->patchJson("/api/projects/{$projectId}/world-items/{$itemId}", [
            'type' => 'world',
            'name' => '幽州边军',
            'summary' => '改为势力资料。',
        ])->assertOk()
            ->assertJsonPath('item.type', 'world')
            ->assertJsonPath('item.name', '幽州边军');

        $this->assertDatabaseHas('world_items', [
            'id' => $itemId,
            'type' => 'world',
            'name' => '幽州边军',
            'summary' => '改为势力资料。',
        ]);
    }

    public function test_writer_can_delete_own_project_with_workspace_data(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'delete-project@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '项目删除测试',
        ])->assertOk()->json('project.id');

        $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '临时主角',
            'summary' => '用于验证项目删除会清理资料。',
        ])->assertOk();

        $nodeId = $this->postJson("/api/projects/{$projectId}/story-nodes", [
            'type' => 'chapter',
            'title' => '第一章节点',
        ])->assertOk()->json('node.id');

        $chapterId = $this->postJson("/api/projects/{$projectId}/chapters", [
            'story_node_id' => $nodeId,
            'title' => '第一章',
            'content' => '这段正文会随项目删除。',
        ])->assertOk()->json('chapter.id');

        DraftCandidate::create([
            'novel_project_id' => $projectId,
            'chapter_id' => $chapterId,
            'story_node_id' => $nodeId,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => '临时候选稿',
            'content' => '候选稿也要删除。',
            'status' => 'pending',
        ]);

        $this->deleteJson("/api/projects/{$projectId}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('novel_projects', ['id' => $projectId]);
        $this->assertDatabaseMissing('world_items', ['novel_project_id' => $projectId]);
        $this->assertDatabaseMissing('story_nodes', ['novel_project_id' => $projectId]);
        $this->assertDatabaseMissing('chapters', ['novel_project_id' => $projectId]);
        $this->assertDatabaseMissing('draft_candidates', ['novel_project_id' => $projectId]);
        $this->assertDatabaseMissing('chapter_workflow_steps', ['novel_project_id' => $projectId]);
    }

    public function test_writer_cannot_delete_another_users_project(): void
    {
        $user = User::create([
            'name' => '作者甲',
            'email' => 'delete-project-owner@example.com',
            'password' => 'password',
        ]);
        $otherUser = User::create([
            'name' => '作者乙',
            'email' => 'delete-project-other@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $otherUser->id,
            'title' => '不能删除的项目',
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/projects/{$project->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('novel_projects', ['id' => $project->id]);
    }

    public function test_deleting_project_releases_reserved_ai_job_quota(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'delete-project-quota@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '删除退额度测试',
        ]);

        /** @var AiJobService $jobs */
        $jobs = app(AiJobService::class);
        $job = $jobs->createJob($user, $project, [
            'task_type' => 'chat',
            'instruction' => '这条任务还在排队。',
        ]);
        $reservedFreeWords = $job->fresh()->reserved_free_words;

        $this->actingAs($user)
            ->deleteJson("/api/projects/{$project->id}")
            ->assertOk();

        $this->assertDatabaseMissing('ai_generation_jobs', ['id' => $job->id]);
        $this->assertDatabaseHas('user_quota_wallets', [
            'user_id' => $user->id,
            'free_words_remaining' => 10000,
        ]);
        $this->assertDatabaseHas('quota_ledgers', [
            'user_id' => $user->id,
            'source' => 'refund',
            'words_delta' => $reservedFreeWords,
            'reason' => 'AI 生成失败退款',
        ]);
    }

    public function test_writer_duplicate_world_item_updates_existing_card(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'dedupe-manual@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '资料去重测试',
        ])->assertOk()->json('project.id');

        $firstItemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '男主，汉室宗亲边缘支系。',
        ])->assertOk()->assertJsonPath('created', true)->json('item.id');

        $secondItemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '开局在幽州边地。',
        ])->assertOk()->assertJsonPath('created', false)->json('item.id');

        $this->assertSame($firstItemId, $secondItemId);
        $this->assertSame(1, \App\Models\WorldItem::where('novel_project_id', $projectId)->where('type', 'character')->where('name', '刘骥（字李武）')->count());
    }

    public function test_writer_similar_character_item_updates_existing_card(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'dedupe-similar@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '近似人物去重测试',
        ])->assertOk()->json('project.id');

        $firstItemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '男主，汉室宗亲边缘支系。',
        ])->assertOk()->assertJsonPath('created', true)->json('item.id');

        $secondItemId = $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'character',
            'name' => '刘骥',
            'summary' => '开局在幽州边地，携带现代记忆。',
        ])->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('meta.merged', true)
            ->json('item.id');

        $this->assertSame($firstItemId, $secondItemId);
        $this->assertSame(1, \App\Models\WorldItem::where('novel_project_id', $projectId)->where('type', 'character')->count());
        $this->assertStringContainsString('现代记忆', \App\Models\WorldItem::findOrFail($firstItemId)->summary);
    }

    public function test_writer_invalid_update_note_is_ignored(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'ignore-useless-note@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '无效资料过滤测试',
        ])->assertOk()->json('project.id');

        $this->postJson("/api/projects/{$projectId}/world-items", [
            'type' => 'note',
            'name' => '本次更新',
            'summary' => '这类临时标题不应该污染资料库。',
        ])->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('ignored', true);

        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $projectId,
            'name' => '本次更新',
        ]);
    }

    public function test_writer_cannot_delete_world_item_from_another_project(): void
    {
        $user = User::create([
            'name' => '作者甲',
            'email' => 'delete-owner@example.com',
            'password' => 'password',
        ]);

        $otherUser = User::create([
            'name' => '作者乙',
            'email' => 'delete-other@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);

        $projectId = $this->postJson('/api/projects', [
            'title' => '自己的项目',
        ])->assertOk()->json('project.id');

        $this->actingAs($otherUser);

        $otherProjectId = $this->postJson('/api/projects', [
            'title' => '别人的项目',
        ])->assertOk()->json('project.id');

        $itemId = $this->postJson("/api/projects/{$otherProjectId}/world-items", [
            'type' => 'note',
            'name' => '别人项目的资料',
            'summary' => '不能被跨项目删除。',
        ])->assertOk()->json('item.id');

        $this->actingAs($user);

        $this->deleteJson("/api/projects/{$projectId}/world-items/{$itemId}")
            ->assertNotFound();

        $this->assertDatabaseHas('world_items', ['id' => $itemId]);
    }
}
