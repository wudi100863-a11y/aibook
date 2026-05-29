<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\NovelProject;

class TenChapterGuideService
{
    private const TARGET_CHAPTERS = 10;

    public function guide(NovelProject $project): array
    {
        $project->loadMissing(['chapters.workflowSteps', 'draftCandidates']);

        $chapters = $project->chapters
            ->sortBy(fn (Chapter $chapter) => [$chapter->position ?: 9999, $chapter->id])
            ->values();

        $guideChapters = $chapters
            ->take(self::TARGET_CHAPTERS)
            ->values()
            ->map(fn (Chapter $chapter, int $index): array => $this->chapterPayload($chapter, $index + 1))
            ->all();

        $current = collect($guideChapters)->first(fn (array $chapter): bool => $chapter['status'] !== 'completed')
            ?? collect($guideChapters)->last()
            ?? null;

        $completed = collect($guideChapters)->where('status', 'completed')->count();

        return [
            'goal' => [
                'title' => '10章开书向导',
                'target_chapters' => self::TARGET_CHAPTERS,
                'target_words' => (int) ($project->target_words ?: 100000),
                'summary' => '从开书设定、章纲、候选稿、采纳正文到资料更新，连续推进前10章。',
            ],
            'progress' => [
                'completed_chapters' => $completed,
                'total_chapters' => self::TARGET_CHAPTERS,
                'created_chapters' => $chapters->count(),
                'percent' => self::TARGET_CHAPTERS > 0 ? round(($completed / self::TARGET_CHAPTERS) * 100, 1) : 0,
            ],
            'current_chapter' => $current,
            'chapters' => $guideChapters,
            'next_action' => $this->nextAction($project, $guideChapters, $current),
            'stage_reminder' => $this->stageReminder($completed, $current),
            'memory_update_summary' => [
                'created' => 0,
                'merged' => 0,
                'ignored' => 0,
            ],
        ];
    }

    public function action(NovelProject $project, array $payload): array
    {
        $guide = $this->guide($project);
        $action = (string) ($payload['action'] ?? $guide['next_action']['action']);
        $chapter = $this->resolveChapter($project, $payload['chapter_id'] ?? $guide['current_chapter']['id'] ?? null);

        return match ($action) {
            'create_missing_outline' => $this->instruction('plan', '这是用户主动触发的十章向导动作。请基于当前创意生成10万字级别规划，并拆出至少20章章纲。每章给出标题、目标、冲突和钩子。', null),
            'start_chapter' => $this->instruction('guide', '这是用户主动触发的十章向导动作。请为当前推荐章节建立章目标，并给出本章要解决的核心冲突。不要重复询问已经确认的开书信息。', $chapter),
            'ask_three_options' => $this->instruction('guide', '这是用户主动触发的十章向导动作。请针对'.$this->chapterName($chapter).'给出三个写法选择，每个包含方向、为什么划算、风险，并标注一个（推荐）。', $chapter),
            'draft_candidate' => $this->instruction('draft', '这是用户主动触发的十章向导动作。请直接为'.$this->chapterName($chapter).'生成一版800到1500字候选稿。只进入候选稿，不要写入正式正文，不要再次给三方案。', $chapter),
            'summarize_chapter' => $this->instruction('summarize', '这是用户主动触发的十章向导动作。请总结'.$this->chapterName($chapter).'的章节摘要、人物状态变化、伏笔变化和时间线事件。', $chapter),
            'update_memory' => $this->instruction('guide', '这是用户主动触发的十章向导动作。请根据已采纳正文，补充长期有价值的资料分组：人物、世界、伏笔、时间线、写作圣经。不要创建“本次更新”这类自由笔记。', $chapter),
            'check_consistency' => $this->instruction('check', '这是用户主动触发的十章向导动作。请检查'.$this->chapterName($chapter).'与前文的人物动机、伏笔、时间线和设定是否冲突。', $chapter),
            'advance_next_chapter' => $this->instruction('guide', '这是用户主动触发的十章向导动作。请进入下一章推进：给出下一章目标和一个推荐推进方向；如果需要选择，再给三个写法选择。不要回到第一章，不要重复开书问题。', $chapter),
            default => $this->instruction('guide', '这是用户主动触发的十章向导动作。请按当前章节状态继续推进，不要重复已经建议或确认过的步骤。', $chapter),
        };
    }

    private function chapterPayload(Chapter $chapter, int $index): array
    {
        $workflowSteps = $chapter->workflowSteps;
        $workflowTotal = $workflowSteps->count();
        $workflowDone = $workflowSteps->whereIn('status', ['confirmed', 'skipped'])->count();
        $pendingCandidates = $chapter->draftCandidates()->where('status', 'pending')->count();
        $hasContent = trim((string) $chapter->content) !== '';

        return [
            'id' => $chapter->id,
            'index' => $index,
            'title' => $chapter->title,
            'summary' => $chapter->summary,
            'word_count' => (int) $chapter->word_count,
            'status' => $hasContent ? 'completed' : ($pendingCandidates > 0 ? 'candidate_ready' : 'needs_work'),
            'workflow_progress' => $workflowTotal > 0 ? round(($workflowDone / $workflowTotal) * 100, 1) : 0,
            'pending_candidates_count' => $pendingCandidates,
        ];
    }

    private function nextAction(NovelProject $project, array $chapters, ?array $current): array
    {
        if (count($chapters) < self::TARGET_CHAPTERS || $project->storyNodes()->where('type', 'chapter')->count() < 20) {
            return [
                'action' => 'create_missing_outline',
                'label' => '生成10万字规划与20章章纲',
                'description' => '先把长篇骨架搭出来，再进入逐章创作。',
            ];
        }

        if (! $current) {
            return [
                'action' => 'check_consistency',
                'label' => '检查前10章一致性',
                'description' => '前10章已具备正文，建议做一次阶段检查。',
            ];
        }

        return match ($current['status']) {
            'candidate_ready' => [
                'action' => 'summarize_chapter',
                'label' => '采纳后补摘要与资料',
                'description' => '候选稿已就绪，采纳正文后补章节摘要和长期资料。',
            ],
            default => [
                'action' => 'ask_three_options',
                'label' => "推进第{$current['index']}章三方案",
                'description' => '先给三个写法选择，再生成候选稿。',
            ],
        };
    }

    private function stageReminder(int $completed, ?array $current): ?array
    {
        $index = $current['index'] ?? $completed;
        if (! in_array($index, [5, 10], true)) {
            return null;
        }

        return [
            'chapter_index' => $index,
            'action' => 'create_missing_outline',
            'message' => $index === 5
                ? '已经推进到第5章，建议制作下一阶段章纲。'
                : '已经推进到第10章，建议做阶段一致性检查和下一卷章纲。',
        ];
    }

    private function resolveChapter(NovelProject $project, mixed $chapterId): ?Chapter
    {
        if (! $chapterId) {
            return null;
        }

        return $project->chapters()->whereKey($chapterId)->first();
    }

    private function instruction(string $taskType, string $instruction, ?Chapter $chapter): array
    {
        return [
            'task_type' => $taskType,
            'instruction' => $instruction,
            'chapter_id' => $chapter?->id,
            'story_node_id' => $chapter?->story_node_id,
            'bind_selection' => (bool) $chapter,
        ];
    }

    private function chapterName(?Chapter $chapter): string
    {
        return $chapter?->title ?: '当前推荐章节';
    }
}
