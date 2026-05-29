<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'title', 'genre', 'status', 'premise', 'style_guide', 'target_words', 'current_words'])]
class NovelProject extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function worldItems(): HasMany
    {
        return $this->hasMany(WorldItem::class);
    }

    public function storyNodes(): HasMany
    {
        return $this->hasMany(StoryNode::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position');
    }

    public function draftCandidates(): HasMany
    {
        return $this->hasMany(DraftCandidate::class)->latest();
    }

    public function workflowSteps(): HasMany
    {
        return $this->hasMany(ChapterWorkflowStep::class);
    }
}
