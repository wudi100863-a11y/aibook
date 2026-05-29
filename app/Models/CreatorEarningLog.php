<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'creator_user_id',
    'buyer_user_id',
    'ai_skill_id',
    'payment_order_id',
    'gross_amount_cents',
    'creator_amount_cents',
    'platform_amount_cents',
    'commission_rate',
    'status',
])]
class CreatorEarningLog extends Model
{
    protected function casts(): array
    {
        return [
            'gross_amount_cents' => 'integer',
            'creator_amount_cents' => 'integer',
            'platform_amount_cents' => 'integer',
            'commission_rate' => 'integer',
        ];
    }
}
