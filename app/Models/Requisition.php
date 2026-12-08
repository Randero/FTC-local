<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requisition extends ClinicModel
{
    protected $casts = ['requested_on' => 'date', 'needed_by' => 'date', 'decided_at' => 'datetime', 'estimated_total' => 'float'];

    public function lines(): HasMany
    {
        return $this->hasMany(RequisitionLine::class)->with('item');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
