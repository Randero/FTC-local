<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends ClinicModel
{
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];

    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }

    public static function current(): ?self
    {
        static $cache = [];

        return $cache[School::currentId()] ??= self::query()->where('is_current', true)->first();
    }
}
