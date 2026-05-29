<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'free_cycle_key',
    'subscription_words_remaining',
    'free_words_remaining',
    'pack_words_remaining',
    'overdraft_used_words',
    'overdraft_limit_words',
    'total_generated_words',
    'total_ai_calls',
    'last_ai_at',
])]
class UserQuotaWallet extends Model
{
    protected function casts(): array
    {
        return [
            'subscription_words_remaining' => 'integer',
            'free_words_remaining' => 'integer',
            'pack_words_remaining' => 'integer',
            'overdraft_used_words' => 'integer',
            'overdraft_limit_words' => 'integer',
            'total_generated_words' => 'integer',
            'total_ai_calls' => 'integer',
            'last_ai_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
