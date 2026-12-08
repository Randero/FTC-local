<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionItem extends ChildModel
{
    protected $casts = [
        'dose_qty' => 'float', 'quantity' => 'float', 'quantity_dispensed' => 'float', 'warnings' => 'array',
    ];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function remaining(): float
    {
        return max(0, $this->quantity - $this->quantity_dispensed);
    }

    public function auditPatientId(): ?int
    {
        return $this->prescription?->patient_id;
    }

    /** "1 tablet BD x 3 days, oral" */
    public function directions(): string
    {
        $unit = $this->item?->unit ?? 'unit';
        $dose = rtrim(rtrim(number_format($this->dose_qty, 2, '.', ''), '0'), '.');

        return trim("$dose $unit ".$this->frequency.' for '.$this->duration_days.' day'.($this->duration_days == 1 ? '' : 's').', '.$this->route);
    }
}
