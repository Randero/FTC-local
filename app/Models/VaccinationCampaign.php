<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VaccinationCampaign extends ClinicModel
{
    protected $casts = ['campaign_date' => 'date'];

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }

    public function immunisations(): HasMany
    {
        return $this->hasMany(Immunisation::class, 'campaign_id');
    }
}
