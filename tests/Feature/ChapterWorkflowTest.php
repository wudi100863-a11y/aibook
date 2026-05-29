<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChapterWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_chapter_creation_initializes_ten_workflow_steps(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'workflow@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '三国',
        ]);

        $chapterId = $this->actingAs($user)->postJson("/api/projects/{$project->id}/chapters", [
            'title' => '第一章',
        ])->assertOk()->json('chapter.id');

        $this->assertDatabaseCount('chapter_workflow_steps', 10);
        $this->assertDatabaseHas('chapter_workflow_steps', [
            'chapter_id' => $chapterId,
            'step_key' => 'three_options',
            'status' => 'pending',
        ]);
    }

    public function test_writer_can_update_own_chapter_workflow_step(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'workflow-update@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '三国',
        ]);

        $chapter = Chapter::create([
            'novel_project_id' => $project->id,
            'title' => '第一章',
        ]);

        $this->actingAs($user)->patchJson("/api/projects/{$project->id}/chapters/{$chapter->id}/workflow/three_options", [
            'status' => 'confirmed',
            'result_summary' => '采用方案二。',
        ])->assertOk()
            ->assertJsonPath('step.status', 'confirmed')
            ->assertJsonPath('workflow.completed', 1);

        $this->assertDatabaseHas('chapter_workflow_steps', [
            'chapter_id' => $chapter->id,
            'step_key' => 'three_options',
            'status' => 'confirmed',
            'result_summary' => '采用方案二。',
        ]);
    }

    public function test_writer_cannot_update_another_projects_workflow(): void
    {
        $user = User::create([
            'name' => '作者甲',
            'email' => 'workflow-owner@example.com',
            'password' => 'password',
        ]);

        $otherUser = User::create([
            'name' => '作者乙',
            'email' => 'workflow-other@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '自己的项目',
        ]);

        $otherProject = NovelProject::create([
            'user_id' => $otherUser->id,
            'title' => '别人的项目',
        ]);

        $otherChapter = Chapter::create([
            'novel_project_id' => $otherProject->id,
            'title' => '第一章',
        ]);

        $this->actingAs($user)->patchJson("/api/projects/{$project->id}/chapters/{$otherChapter->id}/workflow/three_options", [
            'status' => 'confirmed',
        ])->assertNotFound();
    }
}
