<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Models\StoryNode;
use App\Support\WordCounter;

class ChapterService
{
    public function __construct(
        private readonly ChapterWorkflowService $workflow,
    ) {
    }

    public function create(NovelProject $project, array $attributes): Chapter
    {
        $this->assertStoryNodeBelongsToProject($project, $attributes['story_node_id'] ?? null);

        $position = (int) $project->chapters()->max('position') + 1;
        $chapter = $project->chapters()->create($attributes + [
            'position' => $position,
            'word_count' => WordCounter::count($attributes['content'] ?? ''),
        ]);

        $this->refreshProjectWords($project);
        $this->workflow->initialize($chapter);

        return $chapter;
    }

    public function update(NovelProject $project, Chapter $chapter, array $attributes): Chapter
    {
        abort_unless($chapter->novel_project_id === $project->id, 404);

        if (array_key_exists('content', $attributes)) {
            $attributes['word_count'] = WordCounter::count($attributes['content']);
        }

        $chapter->update($attributes);
        $this->refreshProjectWords($project);

        return $chapter->fresh();
    }

    public function refreshProjectWords(NovelProject $project): void
    {
        $project->update([
            'current_words' => (int) $project->chapters()->sum('word_count'),
        ]);
    }

    private function assertStoryNodeBelongsToProject(NovelProject $project, mixed $storyNodeId): void
    {
        if (! $storyNodeId) {
            return;
        }

        abort_unless(StoryNode::whereKey($storyNodeId)->where('novel_project_id', $project->id)->exists(), 404);
    }
}
