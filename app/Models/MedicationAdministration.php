<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationAdministration extends ClinicModel
{
    protected $casts = ['scheduled_at' => 'datetime', 'administered_at' => 'datetime'];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MedicationSchedule::class, 'medication_schedule_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->scheduled_at->lt(now()->subMinutes(30));
    }
}
