<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends ChildModel
{
    protected $casts = ['is_granted' => 'boolean', 'signed_on' => 'date'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
