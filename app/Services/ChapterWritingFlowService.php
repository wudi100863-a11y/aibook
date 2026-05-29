<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\DraftCandidate;
use App\Models\NovelProject;
use App\Models\User;
use App\Support\WordCounter;

class ChapterWritingFlowService
{
    public function __construct(
        private readonly ChapterService $chapters,
        private readonly ChapterWorkflowService $workflow,
        private readonly WorldItemService $worldItems,
    ) {
    }

    public function createCandidateFromChapterAction(User $user, NovelProject $project, array $payload): array
    {
        $chapter = $this->resolveOrCreateChapterShell($project, $payload);
        $content = (string) ($payload['content'] ?? '');
        $title = mb_substr((string) ($payload['title'] ?? $chapter?->title ?? 'AI 正文候选稿'), 0, 160);
        $taskSheet = $this->taskSheetFromPayload($payload);

        $candidate = DraftCandidate::create([
            'novel_project_id' => $project->id,
            'chapter_id' => $chapter?->id,
            'story_node_id' => $payload['story_node_id'] ?? $chapter?->story_node_id,
            'user_id' => $user->id,
            'task_type' => 'draft',
            'title' => $title !== '' ? $title : 'AI 正文候选稿',
            'content' => $content,
            'status' => 'pending',
            'context_snapshot' => [
                'chapter_task_sheet' => $taskSheet,
                'chapter_summary' => (string) ($payload['summary'] ?? ''),
                'source' => 'chapter_action',
            ],
        ]);

        if ($chapter && $taskSheet !== []) {
            $this->workflow->suggest($chapter, 'chapter_goal', $this->taskSheetSummary($taskSheet));
        }

        return [
            'type' => 'create_candidate',
            'id' => $candidate->id,
            'label' => $candidate->title,
            'candidate' => $this->candidatePayload($candidate, 'candidate_from_chapter_action'),
        ];
    }

    public function createCandidate(User $user, NovelProject $project, array $payload, ?Chapter $currentChapter = null): array
    {
        $chapter = $this->resolveOrCreateChapterShell($project, $payload) ?? $currentChapter;
        if ($chapter && $chapter->novel_project_id !== $project->id) {
            $chapter = null;
        }

        $taskSheet = $this->taskSheetFromPayload($payload);
        $context = $payload['context_snapshot'] ?? [];
        if (! is_array($context)) {
            $context = [];
        }

        if ($taskSheet !== []) {
            $context['chapter_task_sheet'] = $taskSheet;
        }

        $candidate = DraftCandidate::create([
            'novel_project_id' => $project->id,
            'chapter_id' => $chapter?->id,
            'story_node_id' => $payload['story_node_id'] ?? $chapter?->story_node_id,
            'user_id' => $user->id,
            'task_type' => (string) ($payload['task_type'] ?? 'draft'),
            'title' => mb_substr((string) ($payload['title'] ?? $chapter?->title ?? 'AI 候选内容'), 0, 160),
            'content' => (string) ($payload['content'] ?? ''),
            'status' => 'pending',
            'context_snapshot' => $context,
        ]);

        if ($chapter && $taskSheet !== []) {
            $this->workflow->suggest($chapter, 'chapter_goal', $this->taskSheetSummary($taskSheet));
        }

        return [
            'type' => 'create_candidate',
            'id' => $candidate->id,
            'label' => $candidate->title,
            'candidate' => $this->candidatePayload($candidate),
        ];
    }

    public function resolveOrCreateRequestedChapter(NovelProject $project, int $position, array $attributes = []): Chapter
    {
        return $this->resolveOrCreateChapterShell($project, [
            'position' => $position,
            ...$attributes,
        ]);
    }

    public function acceptCandidate(NovelProject $project, DraftCandidate $candidate, string $mode = 'append'): array
    {
        $chapter = $candidate->chapter;

        if (! $chapter) {
            $chapter = $project->chapters()->create([
                'story_node_id' => $candidate->story_node_id,
                'title' => $candidate->title,
                'content' => '',
                'position' => ((int) $project->chapters()->max('position')) + 1,
            ]);
        }

        $content = $mode === 'replace'
            ? $candidate->content
            : trim(($chapter->content ?? '')."\n\n".$candidate->content);

        $summary = $this->acceptedSummary($candidate, $content, (string) $chapter->summary);
        $chapter = $this->chapters->update($project, $chapter, [
            'content' => $content,
            'summary' => $summary,
        ]);

        $candidate->update(['status' => 'accepted', 'chapter_id' => $chapter->id]);

        $knowledge = $this->applyKnowledgeSuggestions($project, $chapter, $candidate);

        $this->workflow->suggest($chapter, 'accept_content', '正文候选稿已采纳。');
        $this->workflow->suggest($chapter, 'chapter_summary', $summary);

        return ['chapter' => $chapter, 'candidate' => $candidate->fresh(), 'knowledge' => $knowledge];
    }

    public function candidatePayload(DraftCandidate $candidate, ?string $source = null): array
    {
        $candidate->loadMissing('chapter:id,title');
        $content = (string) $candidate->content;
        $context = $candidate->context_snapshot ?? [];

        return array_filter([
            'id' => $candidate->id,
            'title' => $candidate->title,
            'chapter_id' => $candidate->chapter_id,
            'chapter_title' => $candidate->chapter?->title,
            'word_count' => WordCounter::count($content),
            'content' => $content,
            'preview' => mb_substr($content, 0, 260),
            'status' => $candidate->status,
            'task_type' => $candidate->task_type,
            'task_sheet' => $context['chapter_task_sheet'] ?? null,
            'source' => $source,
        ], fn ($value) => $value !== null);
    }

    private function resolveOrCreateChapterShell(NovelProject $project, array $payload): ?Chapter
    {
        $chapterId = $payload['chapter_id'] ?? null;
        if ($chapterId) {
            $chapter = Chapter::whereKey($chapterId)
                ->where('novel_project_id', $project->id)
                ->first();

            if ($chapter) {
                return $chapter;
            }
        }

        if (! isset($payload['position'])) {
            return null;
        }

        $position = max(1, (int) $payload['position']);
        $chapter = $project->chapters()->where('position', $position)->first();
        if ($chapter) {
            return $chapter;
        }

        return $project->chapters()->create([
            'story_node_id' => $payload['story_node_id'] ?? null,
            'title' => mb_substr((string) ($payload['chapter_title'] ?? $payload['title'] ?? "第 {$position} 章"), 0, 160),
            'content' => '',
            'summary' => '',
            'position' => $position,
            'word_count' => 0,
        ]);
    }

    private function taskSheetFromPayload(array $payload): array
    {
        $sheet = $payload['task_sheet'] ?? [];
        if (! is_array($sheet)) {
            $sheet = [];
        }

        foreach (['goal', 'characters', 'must_happen', 'forbidden', 'pace', 'foreshadow', 'ending_state'] as $key) {
            if (isset($payload[$key]) && ! isset($sheet[$key])) {
                $sheet[$key] = $payload[$key];
            }
        }

        return $sheet;
    }

    private function taskSheetSummary(array $sheet): string
    {
        return collect($sheet)
            ->map(fn ($value, string $key): string => $key.': '.(is_array($value) ? implode('；', $value) : (string) $value))
            ->filter(fn (string $line): bool => trim($line) !== '')
            ->implode("\n");
    }

    private function acceptedSummary(DraftCandidate $candidate, string $content, string $existingSummary): string
    {
        $context = $candidate->context_snapshot ?? [];
        $summary = trim((string) ($context['chapter_summary'] ?? ''));

        if ($summary !== '') {
            return $summary;
        }

        if (trim($existingSummary) !== '') {
            return $existingSummary;
        }

        return mb_substr(trim($content), 0, 220);
    }

    private function applyKnowledgeSuggestions(NovelProject $project, Chapter $chapter, DraftCandidate $candidate): array
    {
        $suggestions = $candidate->context_snapshot['knowledge_update_suggestions'] ?? [];
        if (! is_array($suggestions)) {
            return [];
        }

        $results = [];
        foreach ($suggestions as $suggestion) {
            if (! is_array($suggestion) || $this->isInvalidKnowledgeSuggestion($suggestion)) {
                continue;
            }

            if (! (($suggestion['stable'] ?? false) === true && ($suggestion['auto_apply'] ?? false) === true)) {
                $stepKey = $this->stepForSuggestion((string) ($suggestion['type'] ?? 'note'));
                $step = $this->workflow->suggest($chapter, $stepKey, (string) ($suggestion['summary'] ?? ''));
                if ($step) {
                    $results[] = ['type' => 'knowledge_update_suggestion', 'id' => $step->id, 'status' => 'suggested'];
                }

                continue;
            }

            $result = $this->worldItems->upsert($project, [
                'type' => (string) ($suggestion['type'] ?? 'note'),
                'name' => (string) ($suggestion['name'] ?? ''),
                'summary' => (string) ($suggestion['summary'] ?? ''),
            ]);

            if (! ($result['ignored'] ?? false)) {
                $results[] = ['type' => 'world_item', 'id' => $result['item']->id, 'created' => $result['created']];
            }
        }

        return $results;
    }

    private function isInvalidKnowledgeSuggestion(array $suggestion): bool
    {
        $name = mb_strtolower(trim((string) ($suggestion['name'] ?? '')));
        $summary = trim((string) ($suggestion['summary'] ?? ''));

        if ($name === '' || $summary === '') {
            return true;
        }

        $blocked = ['this update', 'current update', '本次更新', '大纲本次更新'];

        return collect($blocked)->contains(fn (string $word): bool => str_contains($name, $word));
    }

    private function stepForSuggestion(string $type): string
    {
        return match ($type) {
            'character' => 'character_state',
            'foreshadow', 'timeline' => 'foreshadow_timeline',
            default => 'consistency_check',
        };
    }
}
