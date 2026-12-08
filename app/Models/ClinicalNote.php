<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Clinical notes are never silently overwritten. Once saved, the clinical text is frozen:
 * a correction is saved as a new note that points back at the one it amends
 * (the original is kept and marked superseded). Only the review stamp and the superseded marker may change.
 */
class ClinicalNote extends ClinicModel
{
    protected const FROZEN = ['history', 'examination', 'subjective', 'objective', 'assessment', 'plan', 'author_id', 'visit_id', 'patient_id', 'kind'];

    protected $casts = ['superseded_at' => 'datetime', 'reviewed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (self $note) {
            if ($note->isDirty(self::FROZEN)) {
                throw new LogicException('Clinical notes cannot be edited. Add an amendment instead.');
            }
        });

        static::deleting(function () {
            throw new LogicException('Clinical notes cannot be deleted.');
        });
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function amends(): BelongsTo
    {
        return $this->belongsTo(self::class, 'amends_note_id');
    }

    public function isAmendment(): bool
    {
        return (bool) $this->amends_note_id;
    }

    public function isSuperseded(): bool
    {
        return (bool) $this->superseded_at;
    }

    public function auditPatientId(): ?int
    {
        return $this->patient_id;
    }
}
