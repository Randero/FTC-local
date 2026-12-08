<?php

namespace App\Models;

use App\Support\Sequence;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Patient extends ClinicModel
{
    use SoftDeletes;

    protected $casts = [
        'date_of_birth' => 'date',
        'archived_at' => 'datetime',
        'has_alert' => 'boolean',
        'height_cm' => 'float',
        'weight_kg' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            $p->clinic_no ??= Sequence::next('clinic_no', Settings::get('prefix_clinic_no', 'CLN'), 5);
        });
    }

    // ---------------------------------------------------------------- relations
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(Arm::class);
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function admissionSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'admission_session_id');
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class)->orderByRaw("CASE severity WHEN 'severe' THEN 1 WHEN 'moderate' THEN 2 ELSE 3 END");
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(PatientCondition::class)->orderByDesc('is_serious');
    }

    public function medications(): HasMany
    {
        return $this->hasMany(PatientMedication::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class)->orderByDesc('is_preferred');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->latest();
    }

    public function labRequests(): HasMany
    {
        return $this->hasMany(LabRequest::class)->with('items.test');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->latest('arrived_at');
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(Vital::class)->orderBy('recorded_at');
    }

    public function immunisations(): HasMany
    {
        return $this->hasMany(Immunisation::class)->orderByDesc('given_on');
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(SickbayAdmission::class)->latest('admitted_at');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class)->latest('referred_at');
    }

    public function homeMedicines(): HasMany
    {
        return $this->hasMany(HomeMedicine::class)->latest('received_on');
    }

    public function excuseSlips(): HasMany
    {
        return $this->hasMany(ExcuseSlip::class)->latest('from_date');
    }

    // ---------------------------------------------------------------- accessors
    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->other_names, $this->last_name])));
    }

    /** "ADEYEMI, Tunde" form used in registers. */
    public function getRegisterNameAttribute(): string
    {
        return mb_strtoupper($this->last_name).', '.trim($this->first_name.' '.$this->other_names);
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1));
    }

    public function getAgeAttribute(): ?float
    {
        return $this->date_of_birth ? round($this->date_of_birth->diffInDays(now()) / 365.25, 1) : null;
    }

    public function getAgeLabelAttribute(): string
    {
        return $this->date_of_birth ? (int) floor($this->date_of_birth->diffInYears(now())).' yrs' : '–';
    }

    public function getClassLabelAttribute(): string
    {
        if ($this->type === 'staff') {
            return 'Staff';
        }

        return trim(($this->schoolClass?->name ?? '').' '.($this->arm?->name ?? '')) ?: '–';
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->height_cm || ! $this->weight_kg) {
            return null;
        }
        $m = $this->height_cm / 100;

        return round($this->weight_kg / ($m * $m), 1);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? route('media.photo', basename($this->photo_path)) : null;
    }

    public function isArchived(): bool
    {
        return $this->status !== 'active';
    }

    // ------------------------------------------------------------------- scopes
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    /** Every word typed must match name, clinic number or admission number. */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        foreach (preg_split('/\s+/', $term) as $word) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
            $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                ->orWhere('other_names', 'like', $like)->orWhere('clinic_no', 'like', $like)
                ->orWhere('admission_no', 'like', $like)->orWhere('staff_no', 'like', $like));
        }

        return $q;
    }

    // ------------------------------------------------------------ alert banner
    /** Severe allergies and serious conditions drive the banner shown on every patient screen. */
    public function refreshAlertFlag(): void
    {
        $alert = $this->allergies()->where('severity', 'severe')->exists()
            || $this->conditions()->where('is_serious', true)->where('is_active', true)->exists();

        if ($alert !== (bool) $this->has_alert) {
            $this->forceFill(['has_alert' => $alert])->saveQuietly();
        }
    }

    public function severeAllergies()
    {
        return $this->allergies->where('severity', 'severe');
    }

    public function seriousConditions()
    {
        return $this->conditions->where('is_serious', true)->where('is_active', true);
    }

    public function drugAllergies()
    {
        return $this->allergies->where('type', 'drug');
    }

    public function auditPatientId(): ?int
    {
        return $this->getKey();
    }

    /** What the live patient picker shows for a selected student. */
    public function pickerPayload(): array
    {
        return [
            'id' => $this->id, 'name' => $this->full_name, 'initials' => $this->initials, 'class' => $this->class_label, 'clinic_no' => $this->clinic_no,
            'admission_no' => $this->admission_no, 'gender' => ucfirst((string) $this->gender), 'age' => $this->age_label, 'residence' => ucfirst($this->residence),
            'alert' => (bool) $this->has_alert && auth()->user()?->hasAnyPermission('patients.medical', 'pharmacy.dispense'),
            'weight' => $this->weight_kg, 'status' => $this->status, 'open_visit' => null,
        ];
    }

    public function attachmentsMorph(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
