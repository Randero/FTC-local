<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SickbayObservation extends ChildModel
{
    protected $casts = ['observed_at' => 'datetime'];

    public function admission(): BelongsTo
    {
        return $this->belongsTo(SickbayAdmission::class, 'sickbay_admission_id');
    }

    public function vital(): BelongsTo
    {
        return $this->belongsTo(Vital::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function auditPatientId(): ?int
    {
        return $this->admission?->patient_id;
    }
}
