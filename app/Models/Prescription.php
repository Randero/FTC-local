<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prescription extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['weight_kg' => 'float'];

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class)->with('item');
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function prescriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    /** Recompute the header status from its lines. */
    public function refreshStatus(): void
    {
        $items = $this->items()->where('status', '!=', 'cancelled')->get();
        if ($items->isEmpty()) {
            $status = 'cancelled';
        } elseif ($items->every(fn ($i) => $i->status === 'dispensed')) {
            $status = 'dispensed';
        } elseif ($items->contains(fn ($i) => $i->quantity_dispensed > 0)) {
            $status = 'partial';
        } else {
            $status = 'pending';
        }
        if ($status !== $this->status) {
            $this->update(['status' => $status]);
        }
    }
}
