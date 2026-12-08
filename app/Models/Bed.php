<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bed extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean'];

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function currentAdmission(): HasOne
    {
        return $this->hasOne(SickbayAdmission::class)->where('status', 'admitted')->with('patient');
    }
}
