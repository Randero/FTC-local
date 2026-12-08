<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExcuseSlip extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isActiveOn($date = null): bool
    {
        $d = $date ? \Carbon\Carbon::parse($date)->startOfDay() : today();

        return $this->from_date->lte($d) && $this->to_date->gte($d);
    }
}
