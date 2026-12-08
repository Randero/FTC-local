<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicationSchedule extends ClinicModel
{
    protected $casts = ['times' => 'array', 'starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function administrations(): HasMany
    {
        return $this->hasMany(MedicationAdministration::class);
    }

    /** Create one pending dose row for every scheduled time between starts_on and ends_on. */
    public function generateDoses(): void
    {
        $rows = [];
        for ($day = $this->starts_on->copy(); $day->lte($this->ends_on); $day->addDay()) {
            foreach ($this->times as $time) {
                $at = Carbon::parse($day->format('Y-m-d').' '.$time);
                $rows[] = [
                    'school_id' => $this->school_id,
                    'medication_schedule_id' => $this->id,
                    'patient_id' => $this->patient_id,
                    'scheduled_at' => $at,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            MedicationAdministration::query()->insertOrIgnore($chunk);
        }
    }
}
