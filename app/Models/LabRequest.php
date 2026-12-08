<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabRequest extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['requested_at' => 'datetime', 'collected_at' => 'datetime', 'completed_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(LabRequestItem::class)->with('test')->orderBy('id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['requested', 'collected'], true);
    }

    public function hasAbnormal(): bool
    {
        return $this->items->contains(fn ($i) => in_array($i->flag, ['low', 'high', 'abnormal'], true));
    }

    /** The request is complete once every test has a result. */
    public function refreshStatus(): void
    {
        if ($this->status === 'cancelled') {
            return;
        }
        $items = $this->items()->get();
        $done = $items->isNotEmpty() && $items->every(fn ($i) => $i->resulted_at !== null);

        if ($done) {
            $this->forceFill(['status' => 'completed', 'completed_at' => $this->completed_at ?? now()])->save();
        } elseif ($this->status === 'completed') {
            $this->forceFill(['status' => $this->collected_at ? 'collected' : 'requested', 'completed_at' => null])->save();
        }
    }
}
