<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'novel_project_id',
    'chapter_id',
    'step_key',
    'status',
    'title',
    'result_summary',
    'ai_message_id',
    'confirmed_by',
    'confirmed_at',
    'metadata',
])]
class ChapterWorkflowStep extends Model
{
    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(NovelProject::class, 'novel_project_id');
    }
}
