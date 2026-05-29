<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'creator_user_id',
    'name',
    'slug',
    'category',
    'summary',
    'description',
    'prompt',
    'example',
    'price_cents',
    'commission_rate',
    'is_official',
    'is_core',
    'is_recommended',
    'review_status',
    'publish_status',
    'review_note',
])]
class AiSkill extends Model
{
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'commission_rate' => 'integer',
            'is_official' => 'boolean',
            'is_core' => 'boolean',
            'is_recommended' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_user_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(AiSkillPurchase::class);
    }

    public function isPublished(): bool
    {
        return $this->review_status === 'approved' && $this->publish_status === 'published';
    }

    public function isFree(): bool
    {
        return $this->price_cents <= 0;
    }
}
