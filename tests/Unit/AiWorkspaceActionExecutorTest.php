<?php

namespace Tests\Unit;

use App\Models\NovelProject;
use App\Models\User;
use App\Services\AiWorkspaceActionExecutor;
use App\Services\DraftCandidateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class AiWorkspaceActionExecutorTest extends TestCase
{
    use RefreshDatabase;

    public function test_executor_creates_workspace_items_from_ai_actions(): void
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

        $content = <<<'TEXT'
我们先补一个主角和第一卷。
```json
{
  "workspace_actions": [
    {"type": "create_world_item", "payload": {"type": "character", "name": "陈无敌", "summary": "寒门谋士，擅长用评书口吻拆局。"}},
    {"type": "create_story_node", "payload": {"type": "volume", "title": "初入三国", "summary": "主角进入乱世。"}}
  ]
}
```
TEXT;

        $executor = app(AiWorkspaceActionExecutor::class);
        $parsed = $executor->extractAssistantText($content);
        $executed = $executor->execute($user, $project, $parsed['actions']);

        $this->assertStringContainsString('我们先补一个主角', $parsed['content']);
        $this->assertCount(2, collect($executed)->whereIn('type', ['create_world_item', 'create_story_node']));
        $this->assertDatabaseHas('world_items', ['name' => '陈无敌']);
        $this->assertDatabaseHas('story_nodes', ['title' => '初入三国']);
    }

    public function test_executor_normalizes_chinese_world_item_types(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'types@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '资料分组测试',
        ]);

        $actions = [
            ['type' => 'create_world_item', 'payload' => ['type' => '写作圣经', 'name' => '评书三国版', 'summary' => '文风规则']],
            ['type' => 'create_world_item', 'payload' => ['type' => '世界观', 'name' => '代笔系统', 'summary' => '会影响社会运行']],
            ['type' => 'create_world_item', 'payload' => ['type' => '伏笔清单', 'name' => '第一回巴望', 'summary' => '后续需要回收']],
            ['type' => 'create_world_item', 'payload' => ['type' => '时间线骨架', 'name' => '黄巾前二分', 'summary' => '阶段事件']],
        ];

        app(AiWorkspaceActionExecutor::class)->execute($user, $project, $actions);

        $this->assertDatabaseHas('world_items', ['name' => '评书三国版', 'type' => 'setting']);
        $this->assertDatabaseHas('world_items', ['name' => '代笔系统', 'type' => 'world']);
        $this->assertDatabaseHas('world_items', ['name' => '第一回巴望', 'type' => 'foreshadow']);
        $this->assertDatabaseHas('world_items', ['name' => '黄巾前二分', 'type' => 'timeline']);
    }

    public function test_executor_updates_existing_world_item_instead_of_creating_duplicate(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'dedupe-ai@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '人物去重测试',
        ]);

        $project->worldItems()->create([
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '男主，汉室宗亲边缘支系。',
        ]);

        $actions = [
            ['type' => 'create_world_item', 'payload' => [
                'type' => 'character',
                'name' => '刘骥（字李武）',
                'summary' => '开局在幽州边地，携带现代记忆。',
            ]],
        ];

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, $actions);

        $this->assertSame('update_world_item', $executed[0]['type']);
        $this->assertSame(1, $project->worldItems()->where('type', 'character')->where('name', '刘骥（字李武）')->count());
        $this->assertDatabaseHas('world_items', [
            'type' => 'character',
            'name' => '刘骥（字李武）',
        ]);
        $this->assertStringContainsString('携带现代记忆', $project->worldItems()->first()->summary);
    }

    public function test_executor_rejects_conflicting_protagonist_name_after_main_character_is_locked(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'protagonist-dedupe@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '乱世三国',
        ]);

        $project->worldItems()->create([
            'type' => 'character',
            'name' => '李毅',
            'summary' => '主角。穿越者；穿越前身份为历史系研究生、历史爱好者。',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'create_world_item',
            'payload' => [
                'type' => 'character',
                'name' => '陈啸',
                'summary' => '主角，穿越者；具备兵法与史料层面的知识储备。',
            ],
        ]]);

        $this->assertSame('ignore_world_item', $executed[0]['type']);
        $this->assertSame(1, $project->worldItems()->where('type', 'character')->count());
        $this->assertDatabaseHas('world_items', [
            'novel_project_id' => $project->id,
            'type' => 'character',
            'name' => '李毅',
        ]);
        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $project->id,
            'type' => 'character',
            'name' => '陈啸',
        ]);
        $this->assertStringNotContainsString('陈啸', $project->worldItems()->first()->summary);
    }

    public function test_executor_ignores_useless_update_notes(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'ignore-action-note@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'AI 无效资料过滤',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'create_world_item',
            'payload' => [
                'type' => 'note',
                'name' => '大纲本次更新',
                'summary' => '这是没有长期价值的临时更新。',
            ],
        ]]);

        $this->assertSame('ignore_world_item', $executed[0]['type']);
        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $project->id,
            'name' => '大纲本次更新',
        ]);
    }

    public function test_executor_reports_world_item_summary_counts(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'summary-action@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '资料摘要统计',
        ]);
        $project->worldItems()->create([
            'type' => 'character',
            'name' => '刘骥（字李武）',
            'summary' => '男主。',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [
            ['type' => 'create_world_item', 'payload' => ['type' => 'character', 'name' => '刘骥', 'summary' => '携带现代记忆。']],
            ['type' => 'create_world_item', 'payload' => ['type' => 'world', 'name' => '幽州边地', 'summary' => '开局地点。']],
            ['type' => 'create_world_item', 'payload' => ['type' => 'note', 'name' => '本章补充', 'summary' => '无效标题。']],
        ]);

        $summary = collect($executed)->firstWhere('type', 'world_item_summary');

        $this->assertSame(['created' => 1, 'merged' => 1, 'ignored' => 1], $summary['counts']);
    }

    public function test_executor_suggests_workflow_step_without_confirming_it(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'workflow-action@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '三国',
        ]);

        $chapter = $project->chapters()->create([
            'title' => '第二章',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'update_workflow_step',
            'payload' => [
                'chapter_id' => $chapter->id,
                'step_key' => 'three_options',
                'result_summary' => '已给出三种写法。',
            ],
        ]]);

        $this->assertSame('update_workflow_step', $executed[0]['type']);
        $this->assertDatabaseHas('chapter_workflow_steps', [
            'chapter_id' => $chapter->id,
            'step_key' => 'three_options',
            'status' => 'suggested',
            'result_summary' => '已给出三种写法。',
        ]);
    }

    public function test_executor_routes_chapter_content_actions_to_bound_candidates(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'chapter-candidate@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $chapter = $project->chapters()->create([
            'title' => 'Chapter 2',
            'position' => 2,
            'content' => '',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'update_chapter',
            'payload' => [
                'chapter_id' => $chapter->id,
                'title' => 'Chapter 2 Draft',
                'summary' => 'The protagonist enters the city.',
                'content' => 'Draft body that must wait for author confirmation.',
            ],
        ]]);

        $this->assertSame('', (string) $chapter->fresh()->content);
        $this->assertDatabaseHas('draft_candidates', [
            'novel_project_id' => $project->id,
            'chapter_id' => $chapter->id,
            'task_type' => 'draft',
            'status' => 'pending',
            'content' => 'Draft body that must wait for author confirmation.',
        ]);
        $this->assertSame('create_candidate', $executed[0]['type']);
        $this->assertSame($chapter->id, $executed[0]['candidate']['chapter_id']);
        $this->assertSame('candidate_from_chapter_action', $executed[0]['candidate']['source']);
    }

    public function test_executor_creates_chapter_shell_when_candidate_targets_missing_position(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'missing-chapter-shell@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'create_chapter',
            'payload' => [
                'position' => 2,
                'title' => 'Chapter 2 Draft',
                'content' => 'Second chapter candidate.',
            ],
        ]]);

        $chapter = $project->chapters()->where('position', 2)->first();

        $this->assertNotNull($chapter);
        $this->assertSame('', (string) $chapter->content);
        $this->assertSame($chapter->id, $executed[0]['candidate']['chapter_id']);
    }

    public function test_create_candidate_without_chapter_id_binds_to_current_chapter(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'candidate-current-chapter@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $chapter = $project->chapters()->create([
            'title' => 'Chapter 3',
            'position' => 3,
            'content' => '',
        ]);

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'create_candidate',
            'payload' => [
                'title' => 'Chapter 3 Candidate',
                'content' => 'Candidate must be tied to the current chapter.',
                'task_type' => 'draft',
            ],
        ]], $chapter);

        $this->assertSame($chapter->id, $executed[0]['candidate']['chapter_id']);
        $this->assertDatabaseHas('draft_candidates', [
            'novel_project_id' => $project->id,
            'chapter_id' => $chapter->id,
            'content' => 'Candidate must be tied to the current chapter.',
        ]);
    }

    public function test_create_world_item_ignores_full_draft_body(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'body-as-knowledge@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $body = implode("\n", array_fill(0, 12, 'Lin pushed open the rusted gate and saw the whole city breathing under the black tide.'));

        $executed = app(AiWorkspaceActionExecutor::class)->execute($user, $project, [[
            'type' => 'create_world_item',
            'payload' => [
                'type' => 'note',
                'name' => 'Chapter draft body',
                'summary' => $body,
            ],
        ]]);

        $this->assertSame('ignore_world_item', $executed[0]['type']);
        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $project->id,
            'name' => 'Chapter draft body',
        ]);
    }

    public function test_executor_no_longer_contains_direct_chapter_write_methods(): void
    {
        $reflection = new ReflectionClass(AiWorkspaceActionExecutor::class);

        $this->assertFalse($reflection->hasMethod('createChapter'));
        $this->assertFalse($reflection->hasMethod('updateChapter'));
    }

    public function test_accepting_candidate_updates_chapter_summary_and_suggests_knowledge_updates(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'accept-candidate@example.com',
            'password' => 'password',
        ]);

        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => 'Chat Flow',
        ]);

        $chapter = $project->chapters()->create([
            'title' => 'Chapter 1',
            'position' => 1,
            'summary' => '',
            'content' => '',
            'word_count' => 0,
        ]);

        $candidate = $project->draftCandidates()->create([
            'chapter_id' => $chapter->id,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => 'Chapter 1 Candidate',
            'content' => 'Lin wakes in the ruined city. He confirms that Mira saved him.',
            'status' => 'pending',
            'context_snapshot' => [
                'chapter_task_sheet' => [
                    'goal' => 'Open the ruined city arc.',
                ],
                'knowledge_update_suggestions' => [
                    [
                        'type' => 'timeline',
                        'name' => 'Chapter 1 event',
                        'summary' => 'Lin wakes in the ruined city.',
                        'critical' => false,
                    ],
                    [
                        'type' => 'character',
                        'name' => 'Mira',
                        'summary' => 'Mira saved Lin before the chapter began.',
                        'critical' => true,
                    ],
                    [
                        'type' => 'note',
                        'name' => 'This update',
                        'summary' => 'Temporary generation note.',
                        'critical' => false,
                    ],
                ],
            ],
        ]);

        $result = app(DraftCandidateService::class)->accept($project, $candidate, 'replace');

        $this->assertSame('Lin wakes in the ruined city. He confirms that Mira saved him.', $result['chapter']->content);
        $this->assertSame('Lin wakes in the ruined city. He confirms that Mira saved him.', $result['chapter']->summary);
        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $project->id,
            'name' => 'Chapter 1 event',
        ]);
        $this->assertDatabaseHas('chapter_workflow_steps', [
            'chapter_id' => $chapter->id,
            'step_key' => 'foreshadow_timeline',
            'status' => 'suggested',
            'result_summary' => 'Lin wakes in the ruined city.',
        ]);
        $this->assertDatabaseHas('chapter_workflow_steps', [
            'chapter_id' => $chapter->id,
            'step_key' => 'character_state',
            'status' => 'suggested',
            'result_summary' => 'Mira saved Lin before the chapter began.',
        ]);
        $this->assertDatabaseMissing('world_items', [
            'novel_project_id' => $project->id,
            'name' => 'This update',
        ]);
    }
}
