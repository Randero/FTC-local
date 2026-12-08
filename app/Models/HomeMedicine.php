<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HomeMedicine extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['received_on' => 'date', 'expires_on' => 'date', 'quantity_received' => 'float', 'quantity_remaining' => 'float'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
