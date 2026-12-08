<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DosingTemplate extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean', 'weight_min_kg' => 'float', 'weight_max_kg' => 'float', 'dose_qty' => 'float'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function fitsWeight(?float $kg): bool
    {
        if ($kg === null) {
            return true;
        }

        return ($this->weight_min_kg === null || $kg >= $this->weight_min_kg) && ($this->weight_max_kg === null || $kg <= $this->weight_max_kg);
    }

    public function totalQuantity(): float
    {
        return $this->dose_qty * $this->doses_per_day * $this->duration_days;
    }
}
