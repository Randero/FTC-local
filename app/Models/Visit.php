<?php

namespace App\Models;

use App\Support\Lists;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Visit extends ClinicModel
{
    use SoftDeletes;

    protected $casts = [
        'arrived_at' => 'datetime',
        'called_at' => 'datetime',
        'completed_at' => 'datetime',
        'follow_up_date' => 'date',
        'follow_up_done_at' => 'datetime',
    ];

    public const OPEN_STATUSES = ['waiting', 'in_triage', 'with_clinician'];

    // ---------------------------------------------------------------- relations
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function attendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attended_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(Vital::class)->orderBy('recorded_at');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class)->orderBy('created_at');
    }

    public function visitDiagnoses(): HasMany
    {
        return $this->hasMany(VisitDiagnosis::class)->with('diagnosis');
    }

    public function labRequests(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LabRequest::class)->with('items.test')->latest('requested_at');
    }

    public function rapidTests(): HasMany
    {
        return $this->hasMany(RapidTest::class)->latest('performed_at');
    }

    public function treatments(): HasMany
    {
        return $this->hasMany(Treatment::class)->orderBy('given_at');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class)->latest();
    }

    public function excuseSlips(): HasMany
    {
        return $this->hasMany(ExcuseSlip::class);
    }

    public function parentContacts(): HasMany
    {
        return $this->hasMany(ParentContact::class)->latest('contacted_at');
    }

    public function admission(): HasOne
    {
        return $this->hasOne(SickbayAdmission::class);
    }

    public function referral(): HasOne
    {
        return $this->hasOne(Referral::class);
    }

    public function incident(): HasOne
    {
        return $this->hasOne(Incident::class);
    }

    // ------------------------------------------------------------------- scopes
    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN_STATUSES);
    }

    public function scopeOnDate(Builder $q, $date): Builder
    {
        return $q->whereDate('arrived_at', $date);
    }

    /** Emergencies first, then urgent, then routine; longest waiting first within a level. */
    public function scopeQueueOrder(Builder $q): Builder
    {
        return $q->orderByRaw("CASE priority WHEN 'emergency' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END")->orderBy('arrived_at');
    }

    public function scopeBetween(Builder $q, $from, $to): Builder
    {
        return $q->whereDate('arrived_at', '>=', $from)->whereDate('arrived_at', '<=', $to);
    }

    // ---------------------------------------------------------------- accessors
    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isRestricted(): bool
    {
        return (bool) $this->restricted_category;
    }

    /** Restricted visits (counselling, reproductive health) are hidden from staff not named for that category. */
    public function hiddenFrom(?User $user): bool
    {
        return $this->restricted_category && ! ($user?->canViewRestricted($this->restricted_category));
    }

    public function waitingMinutes(): int
    {
        $end = $this->called_at ?? $this->completed_at ?? now();

        return max(0, (int) $this->arrived_at->diffInMinutes($end));
    }

    public function getOutcomeLabelAttribute(): ?string
    {
        return $this->outcome ? (Lists::outcomes()[$this->outcome] ?? $this->outcome) : null;
    }

    public function getPrimaryDiagnosisAttribute(): ?string
    {
        $d = $this->visitDiagnoses->firstWhere('type', 'primary') ?? $this->visitDiagnoses->first();

        return $d?->diagnosis?->name;
    }

    /** Latest version of each note chain: originals that were amended are not "current". */
    public function currentNotes()
    {
        return $this->notes->whereNull('superseded_at');
    }

    public function auditPatientId(): ?int
    {
        return $this->patient_id;
    }
}
