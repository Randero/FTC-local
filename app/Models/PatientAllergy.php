<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientAllergy extends ChildModel
{
    use SoftDeletes;

    protected static function booted(): void
    {
        $refresh = fn (self $a) => $a->patient?->refreshAlertFlag();
        static::saved($refresh);
        static::deleted($refresh);
        static::restored($refresh);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
