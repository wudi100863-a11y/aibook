<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['novel_project_id', 'chapter_id', 'story_node_id', 'user_id', 'task_type', 'title', 'content', 'status', 'context_snapshot'])]
class DraftCandidate extends Model
{
    protected function casts(): array
    {
        return ['context_snapshot' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(NovelProject::class, 'novel_project_id');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
