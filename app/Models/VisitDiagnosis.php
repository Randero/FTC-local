<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitDiagnosis extends ChildModel
{
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }

    public function auditPatientId(): ?int
    {
        return $this->visit?->patient_id;
    }
}
