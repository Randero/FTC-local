<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Treatment extends ClinicModel
{
    protected $casts = ['given_at' => 'datetime'];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }
}
