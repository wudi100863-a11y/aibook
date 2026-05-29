<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\DraftCandidate;
use App\Models\NovelProject;

class DraftCandidateService
{
    public function __construct(
        private readonly ChapterService $chapters,
        private readonly ChapterWritingFlowService $writingFlow,
    ) {
    }

    public function accept(NovelProject $project, DraftCandidate $candidate, string $mode = 'append'): array
    {
        abort_unless($candidate->novel_project_id === $project->id, 404);

        return $this->writingFlow->acceptCandidate($project, $candidate, $mode);
    }

    public function discard(NovelProject $project, DraftCandidate $candidate): DraftCandidate
    {
        abort_unless($candidate->novel_project_id === $project->id, 404);

        $candidate->update(['status' => 'discarded']);

        return $candidate->fresh();
    }
}
