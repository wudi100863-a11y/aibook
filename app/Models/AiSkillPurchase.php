<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ai_skill_id', 'payment_order_id', 'is_permanent', 'purchased_at'])]
class AiSkillPurchase extends Model
{
    protected function casts(): array
    {
        return [
            'is_permanent' => 'boolean',
            'purchased_at' => 'datetime',
        ];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(AiSkill::class, 'ai_skill_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
