<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SickbayAdmission extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['admitted_at' => 'datetime', 'discharged_at' => 'datetime'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class)->with('ward');
    }

    public function admitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function discharger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discharged_by');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(SickbayObservation::class)->latest('observed_at');
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(Vital::class, 'sickbay_admission_id')->orderBy('recorded_at');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MedicationSchedule::class, 'sickbay_admission_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'admitted';
    }

    public function hoursAdmitted(): float
    {
        $end = $this->discharged_at ?? now();

        return round($this->admitted_at->diffInMinutes($end) / 60, 1);
    }

    public function isLongStay(): bool
    {
        return $this->isActive() && $this->hoursAdmitted() >= Settings::get('sickbay_alert_hours', 24);
    }

    public function lengthLabel(): string
    {
        $h = $this->hoursAdmitted();

        return $h < 24 ? $h.' hrs' : round($h / 24, 1).' days';
    }

    public function nextObservationDue(): ?\Illuminate\Support\Carbon
    {
        if (! $this->isActive()) {
            return null;
        }
        $last = $this->observations->first()?->observed_at ?? $this->admitted_at;

        return $last->copy()->addMinutes($this->obs_interval_minutes);
    }

    public function auditPatientId(): ?int
    {
        return $this->patient_id;
    }
}
