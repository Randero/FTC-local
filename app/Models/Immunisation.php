<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Immunisation extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['given_on' => 'date', 'next_due_on' => 'date'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VaccinationCampaign::class, 'campaign_id');
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }
}
