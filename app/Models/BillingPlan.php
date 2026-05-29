<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'type',
    'slug',
    'name',
    'summary',
    'description',
    'price_cents',
    'included_words',
    'period_days',
    'sort_order',
    'is_active',
    'is_recommended',
    'metadata',
])]
class BillingPlan extends Model
{
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'included_words' => 'integer',
            'period_days' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_recommended' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }
}
