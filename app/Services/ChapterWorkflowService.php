<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterWorkflowStep;
use App\Models\NovelProject;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChapterWorkflowService
{
    public const STATUSES = ['pending', 'suggested', 'confirmed', 'skipped', 'blocked'];

    public const STEPS = [
        ['key' => 'knowledge_review', 'title' => '资料审阅'],
        ['key' => 'chapter_goal', 'title' => '章目标'],
        ['key' => 'three_options', 'title' => '三方案'],
        ['key' => 'beats', 'title' => '节拍'],
        ['key' => 'draft_candidate', 'title' => '候选稿'],
        ['key' => 'accept_content', 'title' => '采纳正文'],
        ['key' => 'chapter_summary', 'title' => '章节摘要'],
        ['key' => 'character_state', 'title' => '人物状态'],
        ['key' => 'foreshadow_timeline', 'title' => '伏笔时间线'],
        ['key' => 'consistency_check', 'title' => '一致性检查'],
    ];

    public function initialize(Chapter $chapter): Collection
    {
        return DB::transaction(function () use ($chapter) {
            foreach (self::STEPS as $index => $step) {
                ChapterWorkflowStep::firstOrCreate([
                    'chapter_id' => $chapter->id,
                    'step_key' => $step['key'],
                ], [
                    'novel_project_id' => $chapter->novel_project_id,
                    'status' => 'pending',
                    'title' => $step['title'],
                    'metadata' => ['position' => $index + 1],
                ]);
            }

            return $this->steps($chapter);
        });
    }

    public function steps(Chapter $chapter): Collection
    {
        $this->initializeMissingSteps($chapter);

        return $chapter->workflowSteps()
            ->get()
            ->sortBy(fn (ChapterWorkflowStep $step) => $step->metadata['position'] ?? $this->stepPosition($step->step_key))
            ->values();
    }

    public function update(Chapter $chapter, string $stepKey, array $attributes, ?User $user = null): ChapterWorkflowStep
    {
        $this->assertValidStep($stepKey);

        $step = $this->steps($chapter)->firstWhere('step_key', $stepKey);
        abort_unless($step, 404);

        $status = $attributes['status'] ?? $step->status;
        if (! in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid workflow status.');
        }

        $updates = [
            'status' => $status,
            'result_summary' => $attributes['result_summary'] ?? $step->result_summary,
            'metadata' => array_merge($step->metadata ?? [], $attributes['metadata'] ?? []),
        ];

        if ($status === 'confirmed' || $status === 'skipped') {
            $updates['confirmed_by'] = $user?->id;
            $updates['confirmed_at'] = now();
        }

        if ($status === 'pending') {
            $updates['confirmed_by'] = null;
            $updates['confirmed_at'] = null;
        }

        $step->update($updates);

        return $step->fresh();
    }

    public function suggest(Chapter $chapter, string $stepKey, string $summary, ?int $aiMessageId = null): ?ChapterWorkflowStep
    {
        if (! $this->isValidStep($stepKey)) {
            return null;
        }

        $step = $this->steps($chapter)->firstWhere('step_key', $stepKey);
        if (! $step) {
            return null;
        }

        $step->update([
            'status' => $step->status === 'confirmed' ? 'confirmed' : 'suggested',
            'result_summary' => $summary,
            'ai_message_id' => $aiMessageId,
        ]);

        return $step->fresh();
    }

    public function projectStats(NovelProject $project): array
    {
        $steps = $project->workflowSteps()->get();
        $total = $steps->count();
        $completed = $steps->whereIn('status', ['confirmed', 'skipped'])->count();
        $blocked = $steps->where('status', 'blocked')->count();

        return [
            'total_steps' => $total,
            'completed_steps' => $completed,
            'blocked_steps' => $blocked,
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
            'active_chapters' => $project->chapters()->count(),
        ];
    }

    public function adminHealthOverview(): array
    {
        $projects = NovelProject::query()
            ->with('user:id,name,email')
            ->withCount('chapters')
            ->latest()
            ->take(20)
            ->get();

        return [
            'projects' => $projects->map(function (NovelProject $project) {
                return [
                    'id' => $project->id,
                    'title' => $project->title,
                    'user' => $project->user,
                    'chapters_count' => $project->chapters_count,
                    ...$this->projectStats($project),
                    'updated_at' => $project->updated_at,
                ];
            })->values(),
            'stuck_projects' => $projects->filter(fn (NovelProject $project) => $this->projectStats($project)['blocked_steps'] > 0)->count(),
        ];
    }

    public function workflowPayload(Chapter $chapter): array
    {
        $steps = $this->steps($chapter);
        $completed = $steps->whereIn('status', ['confirmed', 'skipped'])->count();

        return [
            'chapter_id' => $chapter->id,
            'steps' => $steps->values(),
            'total' => $steps->count(),
            'completed' => $completed,
            'progress' => $steps->count() > 0 ? round(($completed / $steps->count()) * 100, 1) : 0,
            'blocked' => $steps->where('status', 'blocked')->values(),
        ];
    }

    private function initializeMissingSteps(Chapter $chapter): void
    {
        foreach (self::STEPS as $index => $step) {
            ChapterWorkflowStep::firstOrCreate([
                'chapter_id' => $chapter->id,
                'step_key' => $step['key'],
            ], [
                'novel_project_id' => $chapter->novel_project_id,
                'status' => 'pending',
                'title' => $step['title'],
                'metadata' => ['position' => $index + 1],
            ]);
        }
    }

    private function stepPosition(string $stepKey): int
    {
        foreach (self::STEPS as $index => $step) {
            if ($step['key'] === $stepKey) {
                return $index + 1;
            }
        }

        return 999;
    }

    private function assertValidStep(string $stepKey): void
    {
        if (! $this->isValidStep($stepKey)) {
            throw new InvalidArgumentException('Invalid workflow step.');
        }
    }

    private function isValidStep(string $stepKey): bool
    {
        return collect(self::STEPS)->contains('key', $stepKey);
    }
}
