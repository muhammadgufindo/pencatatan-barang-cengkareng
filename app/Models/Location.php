<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'area', 'last_checked_at'])]
class Location extends Model
{
    protected function casts(): array
    {
        return ['last_checked_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function isCheckOverdue(): bool
    {
        return ! $this->last_checked_at || $this->last_checked_at->lt(now()->subDays(30));
    }
}
