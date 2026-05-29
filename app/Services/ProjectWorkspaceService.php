<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\NovelProject;
use App\Models\User;

class ProjectWorkspaceService
{
    public function __construct(
        private readonly ChapterWorkflowService $workflow,
    ) {
    }

    public function load(NovelProject $project, User $user): array
    {
        $chapters = $project->chapters()->get();

        return [
            'project' => $project,
            'world_items' => $project->worldItems()->orderBy('type')->orderBy('name')->get(),
            'story_nodes' => $project->storyNodes()->orderBy('position')->get(),
            'chapters' => $chapters,
            'draft_candidates' => $project->draftCandidates()->with('chapter:id,title,position')->take(20)->get(),
            'workflow' => $chapters->mapWithKeys(fn ($chapter) => [
                $chapter->id => $this->workflow->workflowPayload($chapter),
            ]),
            'ai_messages' => AiConversation::query()
                ->where('novel_project_id', $project->id)
                ->where('user_id', $user->id)
                ->first()
                ?->messages()
                ->orderByDesc('id')
                ->take(30)
                ->get()
                ->sortBy('id')
                ->values() ?? [],
        ];
    }
}
