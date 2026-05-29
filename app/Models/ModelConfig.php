<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'base_url', 'api_key', 'model', 'purpose', 'prompt_cost_per_1k_tokens_cents', 'completion_cost_per_1k_tokens_cents', 'is_active', 'options'])]
#[Hidden(['api_key'])]
class ModelConfig extends Model
{
    protected function casts(): array
    {
        return [
            'prompt_cost_per_1k_tokens_cents' => 'integer',
            'completion_cost_per_1k_tokens_cents' => 'integer',
            'is_active' => 'boolean',
            'options' => 'array',
        ];
    }
}
