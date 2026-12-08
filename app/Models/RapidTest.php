<?php

namespace App\Models;

use App\Support\Lists;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapidTest extends ClinicModel
{
    protected $casts = ['performed_at' => 'datetime'];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function getTestLabelAttribute(): string
    {
        return Lists::rapidTests()[$this->test] ?? $this->test;
    }
}
