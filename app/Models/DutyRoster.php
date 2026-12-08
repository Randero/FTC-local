<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyRoster extends ClinicModel
{
    protected $casts = ['duty_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
