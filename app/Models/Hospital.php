<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Hospital extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean', 'distance_km' => 'float'];

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }
}
