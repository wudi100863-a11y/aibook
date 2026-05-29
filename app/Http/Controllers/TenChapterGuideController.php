<?php

namespace App\Http\Controllers;

use App\Models\NovelProject;
use App\Services\TenChapterGuideService;
use Illuminate\Http\Request;

class TenChapterGuideController extends Controller
{
    public function __construct(private readonly TenChapterGuideService $guide)
    {
    }

    public function show(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        return $this->guide->guide($project);
    }

    public function action(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'action' => ['required', 'in:create_missing_outline,start_chapter,ask_three_options,draft_candidate,summarize_chapter,update_memory,check_consistency,advance_next_chapter'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
        ]);

        if (! empty($validated['chapter_id'])) {
            abort_unless($project->chapters()->whereKey($validated['chapter_id'])->exists(), 404);
        }

        return $this->guide->action($project, $validated);
    }

    private function authorizeProject(Request $request, NovelProject $project): void
    {
        abort_unless($project->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }
}
