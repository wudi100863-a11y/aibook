<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id',
    'novel_project_id',
    'model_config_id',
    'task_type',
    'model',
    'prompt_tokens',
    'completion_tokens',
    'total_tokens',
    'input_chars',
    'output_chars',
    'duration_ms',
    'succeeded',
    'error_message',
    'metadata',
])]
class AiCallLog extends Model
{
    protected function casts(): array
    {
        return [
            'succeeded' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
