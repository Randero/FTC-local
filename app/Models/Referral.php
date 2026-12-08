<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Referral extends ClinicModel
{
    use SoftDeletes;

    protected $casts = [
        'referred_at' => 'datetime', 'departed_at' => 'datetime', 'parent_notified' => 'boolean', 'parent_notified_at' => 'datetime',
        'admitted_on' => 'date', 'discharged_on' => 'date', 'returned_on' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function escort(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escort_user_id');
    }

    public function parentNotifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_notified_by');
    }

    public function auditPatientId(): ?int
    {
        return $this->patient_id;
    }
}
