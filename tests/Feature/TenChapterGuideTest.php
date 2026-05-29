<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\DraftCandidate;
use App\Models\NovelProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenChapterGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_summarizes_empty_project_and_recommends_missing_outline(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'guide-empty@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '十章向导空项目',
            'target_words' => 100000,
        ]);

        $this->actingAs($user)->getJson("/api/projects/{$project->id}/ten-chapter-guide")
            ->assertOk()
            ->assertJsonPath('goal.title', '10章开书向导')
            ->assertJsonPath('goal.target_chapters', 10)
            ->assertJsonPath('goal.target_words', 100000)
            ->assertJsonPath('progress.completed_chapters', 0)
            ->assertJsonPath('next_action.action', 'create_missing_outline')
            ->assertJsonPath('current_chapter', null);
    }

    public function test_guide_tracks_existing_chapters_candidates_and_stage_reminder(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'guide-five@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '十章向导五章',
            'target_words' => 100000,
        ]);

        for ($index = 1; $index <= 5; $index += 1) {
            $chapter = Chapter::create([
                'novel_project_id' => $project->id,
                'title' => "第{$index}章",
                'content' => $index <= 4 ? "第{$index}章正文" : '',
                'summary' => $index <= 4 ? "第{$index}章摘要" : '',
                'position' => $index,
                'word_count' => $index <= 4 ? 10 : 0,
            ]);

            if ($index === 5) {
                DraftCandidate::create([
                    'novel_project_id' => $project->id,
                    'chapter_id' => $chapter->id,
                    'user_id' => $user->id,
                    'task_type' => 'draft',
                    'title' => '第五章候选',
                    'content' => '候选正文',
                    'status' => 'pending',
                ]);
            }
        }

        $response = $this->actingAs($user)->getJson("/api/projects/{$project->id}/ten-chapter-guide")
            ->assertOk()
            ->assertJsonPath('progress.completed_chapters', 4)
            ->assertJsonPath('current_chapter.title', '第5章')
            ->assertJsonPath('current_chapter.index', 5)
            ->assertJsonPath('stage_reminder.chapter_index', 5)
            ->assertJsonPath('stage_reminder.action', 'create_missing_outline')
            ->json();

        $this->assertSame(5, $response['chapters'][4]['index']);
        $this->assertSame(1, $response['chapters'][4]['pending_candidates_count']);
    }

    public function test_guide_action_returns_ai_instruction_without_mutating_content(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'guide-action@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '十章动作项目',
        ]);
        $chapter = Chapter::create([
            'novel_project_id' => $project->id,
            'title' => '第二章',
            'position' => 2,
        ]);

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ten-chapter-guide/actions", [
            'action' => 'draft_candidate',
            'chapter_id' => $chapter->id,
        ])->assertOk()
            ->assertJsonPath('task_type', 'draft')
            ->assertJsonPath('chapter_id', $chapter->id)
            ->assertJsonPath('bind_selection', true)
            ->assertJsonPath('instruction', fn (string $instruction): bool => str_contains($instruction, '第二章')
                && str_contains($instruction, '候选稿'));

        $this->assertDatabaseHas('chapters', [
            'id' => $chapter->id,
            'content' => null,
        ]);
        $this->assertDatabaseMissing('draft_candidates', [
            'chapter_id' => $chapter->id,
        ]);
    }

    public function test_three_option_guide_action_is_separated_from_normal_chat(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'guide-three-options@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '向导分层项目',
        ]);
        $chapter = Chapter::create([
            'novel_project_id' => $project->id,
            'title' => '第二章',
            'position' => 2,
        ]);

        $this->actingAs($user)->postJson("/api/projects/{$project->id}/ten-chapter-guide/actions", [
            'action' => 'ask_three_options',
            'chapter_id' => $chapter->id,
        ])->assertOk()
            ->assertJsonPath('task_type', 'guide')
            ->assertJsonPath('chapter_id', $chapter->id)
            ->assertJsonPath('instruction', fn (string $instruction): bool => str_contains($instruction, '用户主动触发的十章向导动作')
                && str_contains($instruction, '三个写法选择'));
    }

    public function test_user_cannot_access_another_projects_guide(): void
    {
        $user = User::create([
            'name' => '作者甲',
            'email' => 'guide-owner@example.com',
            'password' => 'password',
        ]);
        $other = User::create([
            'name' => '作者乙',
            'email' => 'guide-other@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $other->id,
            'title' => '别人的向导',
        ]);

        $this->actingAs($user)->getJson("/api/projects/{$project->id}/ten-chapter-guide")
            ->assertForbidden();
    }
}
