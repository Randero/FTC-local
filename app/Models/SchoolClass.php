<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends ClinicModel
{
    protected $table = 'school_classes';

    protected $casts = ['is_final' => 'boolean', 'is_active' => 'boolean'];

    public function nextClass(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_class_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('level')->orderBy('name');
    }
}
