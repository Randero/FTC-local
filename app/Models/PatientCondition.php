<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientCondition extends ChildModel
{
    use SoftDeletes;

    protected $casts = ['is_serious' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        $refresh = fn (self $c) => $c->patient?->refreshAlertFlag();
        static::saved($refresh);
        static::deleted($refresh);
        static::restored($refresh);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
