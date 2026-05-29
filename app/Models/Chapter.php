<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['novel_project_id', 'story_node_id', 'title', 'content', 'summary', 'position', 'word_count'])]
class Chapter extends Model
{
    public function project(): BelongsTo
    {
        return $this->belongsTo(NovelProject::class, 'novel_project_id');
    }

    public function storyNode(): BelongsTo
    {
        return $this->belongsTo(StoryNode::class);
    }

    public function workflowSteps(): HasMany
    {
        return $this->hasMany(ChapterWorkflowStep::class);
    }

    public function draftCandidates(): HasMany
    {
        return $this->hasMany(DraftCandidate::class);
    }
}
