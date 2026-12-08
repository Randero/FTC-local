<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vital extends ClinicModel
{
    protected $casts = [
        'recorded_at' => 'datetime',
        'flags' => 'array',
        'temperature_c' => 'float',
        'weight_kg' => 'float',
        'height_cm' => 'float',
        'glucose_mgdl' => 'float',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function bloodPressure(): ?string
    {
        return $this->systolic && $this->diastolic ? $this->systolic.'/'.$this->diastolic : null;
    }

    public function isFlagged(string $param): bool
    {
        return isset(($this->flags ?? [])[$param]);
    }
}
