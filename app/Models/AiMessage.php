<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['ai_conversation_id', 'role', 'content', 'metadata'])]
class AiMessage extends Model
{
    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
