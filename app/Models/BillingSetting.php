<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'free_words_per_month',
    'overdraft_limit_words',
    'free_quota_enabled',
    'overdraft_enabled',
])]
class BillingSetting extends Model
{
    protected function casts(): array
    {
        return [
            'free_words_per_month' => 'integer',
            'overdraft_limit_words' => 'integer',
            'free_quota_enabled' => 'boolean',
            'overdraft_enabled' => 'boolean',
        ];
    }
}
