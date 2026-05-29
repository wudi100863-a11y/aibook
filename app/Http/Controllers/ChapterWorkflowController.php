<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\NovelProject;
use App\Services\ChapterWorkflowService;
use Illuminate\Http\Request;

class ChapterWorkflowController extends Controller
{
    public function __construct(
        private readonly ChapterWorkflowService $workflow,
    ) {
    }

    public function show(Request $request, NovelProject $project, Chapter $chapter): array
    {
        $this->authorizeChapter($request, $project, $chapter);

        return ['workflow' => $this->workflow->workflowPayload($chapter)];
    }

    public function update(Request $request, NovelProject $project, Chapter $chapter, string $step): array
    {
        $this->authorizeChapter($request, $project, $chapter);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,suggested,confirmed,skipped,blocked'],
            'result_summary' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ]);

        return [
            'step' => $this->workflow->update($chapter, $step, $validated, $request->user()),
            'workflow' => $this->workflow->workflowPayload($chapter),
        ];
    }

    public function runAi(Request $request, NovelProject $project, Chapter $chapter, string $step): array
    {
        $this->authorizeChapter($request, $project, $chapter);

        $validated = $request->validate([
            'instruction' => ['nullable', 'string'],
        ]);

        $stepTitle = collect(ChapterWorkflowService::STEPS)->firstWhere('key', $step)['title'] ?? $step;

        return [
            'instruction' => trim(($validated['instruction'] ?? '') ?: "请围绕当前章节推进「{$stepTitle}」这一步，给出可确认的建议。"),
            'task_type' => 'chat',
            'chapter_id' => $chapter->id,
            'story_node_id' => $chapter->story_node_id,
            'step_key' => $step,
        ];
    }

    private function authorizeChapter(Request $request, NovelProject $project, Chapter $chapter): void
    {
        abort_unless($project->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        abort_unless($chapter->novel_project_id === $project->id, 404);
    }
}
