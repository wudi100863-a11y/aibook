<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'label', 'created_by', 'used_by', 'used_at', 'expires_at', 'is_active'])]
class InvitationCode extends Model
{
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function canBeUsed(): bool
    {
        return $this->is_active
            && $this->used_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
