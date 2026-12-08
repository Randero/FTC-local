<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Term extends ClinicModel
{
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public static function current(): ?self
    {
        static $cache = [];

        return $cache[School::currentId()] ??= self::query()->with('session')->where('is_current', true)->first();
    }

    /** Term that contains a date, falling back to the current term. */
    public static function containing($date): ?self
    {
        return self::query()->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->first() ?? self::current();
    }

    public function getLabelAttribute(): string
    {
        return $this->name.($this->session ? ' ('.$this->session->name.')' : '');
    }
}
