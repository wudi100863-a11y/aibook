<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'order_no',
    'user_id',
    'payable_type',
    'payable_id',
    'channel',
    'amount_cents',
    'currency',
    'status',
    'provider_trade_no',
    'provider_payload',
    'paid_at',
])]
class PaymentOrder extends Model
{
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'provider_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
