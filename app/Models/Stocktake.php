<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stocktake extends ClinicModel
{
    protected $casts = ['counted_on' => 'date', 'finalised_at' => 'datetime'];

    public function lines(): HasMany
    {
        return $this->hasMany(StocktakeLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finaliser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalised_by');
    }

    public function isFinal(): bool
    {
        return $this->status === 'finalised';
    }
}
