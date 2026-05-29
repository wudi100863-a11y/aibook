<?php

namespace Tests\Unit;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\User;
use App\Services\NovelContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovelContextBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_context_keeps_current_chapter_excerpt_and_recent_candidates(): void
    {
        [$project, $chapter] = $this->projectWithHeavyContext();
        $candidate = $project->draftCandidates()->create([
            'user_id' => $project->user_id,
            'chapter_id' => $chapter->id,
            'task_type' => 'draft',
            'title' => '第十二章候选稿',
            'content' => str_repeat('候选稿正文。', 80),
            'status' => 'pending',
            'context_snapshot' => [],
        ]);

        $context = app(NovelContextBuilder::class)->buildForTask('chat', $project, $chapter);

        $this->assertArrayHasKey('content_excerpt', $context['current_chapter']);
        $this->assertStringContainsString('章节12正文', $context['current_chapter']['content_excerpt']);
        $this->assertSame($candidate->title, $context['pending_candidates'][0]['title']);
        $this->assertStringContainsString('候选稿正文', $context['pending_candidates'][0]['content_excerpt']);
        $this->assertLessThanOrEqual(10, count($context['story_outline']));
        $this->assertLessThanOrEqual(12, collect($context['knowledge'])->flatten(1)->count());
    }

    public function test_draft_context_keeps_current_chapter_excerpt_and_related_recent_chapters(): void
    {
        [$project, $chapter] = $this->projectWithHeavyContext();

        $context = app(NovelContextBuilder::class)->buildForTask('draft', $project, $chapter);

        $this->assertArrayHasKey('content_excerpt', $context['current_chapter']);
        $this->assertLessThanOrEqual(2500, mb_strlen($context['current_chapter']['content_excerpt']));
        $this->assertLessThanOrEqual(5, count($context['recent_chapters']));
    }

    public function test_context_keeps_only_locked_main_character_when_conflicting_protagonist_cards_exist(): void
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'context-protagonist@example.com',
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
        $project->worldItems()->create([
            'type' => 'character',
            'name' => '陈啸',
            'summary' => '主角，穿越者；具备兵法与史料层面的知识储备。',
        ]);

        $context = app(NovelContextBuilder::class)->buildForTask('draft', $project->fresh());

        $characters = $context['knowledge']['character'] ?? [];
        $this->assertSame(['李毅'], array_column($characters, 'name'));
    }

    private function projectWithHeavyContext(): array
    {
        $user = User::create([
            'name' => '作者',
            'email' => 'context-builder@example.com',
            'password' => 'password',
        ]);
        $project = NovelProject::create([
            'user_id' => $user->id,
            'title' => '上下文瘦身测试',
            'premise' => '一个很长的故事创意。',
        ]);

        for ($i = 1; $i <= 30; $i += 1) {
            $project->storyNodes()->create([
                'type' => 'chapter',
                'title' => "第{$i}章",
                'summary' => str_repeat("第{$i}章摘要。", 20),
                'position' => $i,
            ]);
            $project->worldItems()->create([
                'type' => $i % 2 === 0 ? 'character' : 'world',
                'name' => "资料{$i}",
                'summary' => str_repeat("资料{$i}摘要。", 20),
            ]);
            $project->chapters()->create([
                'title' => "第{$i}章",
                'summary' => str_repeat("章节{$i}摘要。", 10),
                'content' => str_repeat("章节{$i}正文。", 120),
                'position' => $i,
            ]);
        }

        return [$project->fresh(), Chapter::where('novel_project_id', $project->id)->where('position', 12)->firstOrFail()];
    }
}
