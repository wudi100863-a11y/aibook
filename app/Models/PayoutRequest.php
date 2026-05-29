<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'amount_cents',
    'status',
    'account_name',
    'account_type',
    'account_identifier',
    'user_note',
    'admin_note',
    'handled_by',
    'handled_at',
])]
class PayoutRequest extends Model
{
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'handled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
