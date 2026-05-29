<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\StoryNode;

class NovelContextBuilder
{
    public function build(NovelProject $project, ?Chapter $chapter = null, ?StoryNode $node = null, ?int $requestedChapterIndex = null): array
    {
        return $this->buildForTask('chat', $project, $chapter, $node, $requestedChapterIndex);
    }

    public function buildForTask(string $taskType, NovelProject $project, ?Chapter $chapter = null, ?StoryNode $node = null, ?int $requestedChapterIndex = null): array
    {
        $project->loadMissing(['worldItems', 'storyNodes', 'chapters', 'draftCandidates.chapter:id,title']);
        $includeExcerpt = in_array($taskType, ['chat', 'draft', 'polish', 'check', 'summarize'], true);
        $outlineLimit = $taskType === 'plan' ? 30 : 10;
        $knowledgeLimit = match ($taskType) {
            'draft', 'check', 'summarize' => 20,
            'plan' => 16,
            default => 12,
        };
        $recentChapterLimit = in_array($taskType, ['check', 'summarize', 'draft'], true) ? 5 : 3;

        return [
            'project' => [
                'title' => $project->title,
                'genre' => $project->genre,
                'premise' => $this->limitText($project->premise, 1200),
                'style_guide' => $this->limitText($project->style_guide, 1200),
                'target_words' => $project->target_words,
                'current_words' => $project->current_words,
            ],
            'current_chapter' => $chapter ? array_filter([
                'title' => $chapter->title,
                'summary' => $this->limitText($chapter->summary, 1200),
                'word_count' => $chapter->word_count,
                'content_excerpt' => $includeExcerpt ? mb_substr($chapter->content ?? '', -2500) : null,
            ], fn ($value) => $value !== null) : null,
            'requested_chapter_index' => $requestedChapterIndex,
            'current_node' => $node ? [
                'type' => $node->type,
                'title' => $node->title,
                'goal' => $this->limitText($node->goal, 1000),
                'summary' => $this->limitText($node->summary, 1000),
            ] : null,
            'story_outline' => $project->storyNodes
                ->sortBy(['position', 'id'])
                ->take($outlineLimit)
                ->map(fn (StoryNode $item) => [
                    'type' => $item->type,
                    'title' => $item->title,
                    'goal' => $this->limitText($item->goal, 600),
                    'summary' => $this->limitText($item->summary, 700),
                ])
                ->values()
                ->all(),
            'knowledge' => $this->filteredWorldItems($project)
                ->take($knowledgeLimit)
                ->groupBy('type')
                ->map(fn ($items) => $items->map(fn ($item) => [
                    'name' => $item->name,
                    'summary' => $this->limitText($item->summary, 800),
                ])->values()->all())
                ->all(),
            'pending_candidates' => $project->draftCandidates
                ->where('status', 'pending')
                ->take($taskType === 'chat' ? 3 : 5)
                ->map(fn ($candidate) => [
                    'title' => $candidate->title,
                    'chapter_title' => $candidate->chapter?->title,
                    'task_type' => $candidate->task_type,
                    'word_count' => mb_strlen((string) $candidate->content),
                    'content_excerpt' => $this->limitText($candidate->content, $taskType === 'chat' ? 1800 : 2500),
                ])
                ->values()
                ->all(),
            'recent_chapters' => $project->chapters
                ->sortByDesc('position')
                ->take($recentChapterLimit)
                ->map(fn (Chapter $item) => [
                    'title' => $item->title,
                    'summary' => $this->limitText($item->summary, 900),
                    'word_count' => $item->word_count,
                ])
                ->values()
                ->all(),
        ];
    }

    private function filteredWorldItems(NovelProject $project)
    {
        $lockedMainCharacterId = null;

        return $project->worldItems
            ->sortBy('id')
            ->filter(function ($item) use (&$lockedMainCharacterId): bool {
                if ($item->type !== 'character' || ! $this->looksLikeMainCharacter($item->name.' '.$item->summary)) {
                    return true;
                }

                if ($lockedMainCharacterId === null) {
                    $lockedMainCharacterId = $item->id;

                    return true;
                }

                return $item->id === $lockedMainCharacterId;
            })
            ->values();
    }

    private function looksLikeMainCharacter(string $text): bool
    {
        $normalized = mb_strtolower($text);
        $mainSignals = ['主角', '男主', '女主', '书胆', '主人公'];
        $identitySignals = ['穿越者', '魂穿', '穿越前', '现代人', '历史爱好者', '历史系', '开局'];

        $hasMainSignal = collect($mainSignals)->contains(fn (string $signal): bool => str_contains($normalized, $signal));
        $hasIdentitySignal = collect($identitySignals)->contains(fn (string $signal): bool => str_contains($normalized, $signal));

        return $hasMainSignal && $hasIdentitySignal;
    }

    private function limitText(?string $value, int $limit): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit).'...';
    }
}
