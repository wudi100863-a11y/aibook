<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'payment_order_id',
    'ai_generation_job_id',
    'source',
    'direction',
    'words_delta',
    'balance_after_words',
    'reason',
    'metadata',
])]
class QuotaLedger extends Model
{
    protected function casts(): array
    {
        return [
            'words_delta' => 'integer',
            'balance_after_words' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentOrder(): BelongsTo
    {
        return $this->belongsTo(PaymentOrder::class);
    }
}
