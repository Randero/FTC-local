<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitionLine extends ChildModel
{
    public $timestamps = false;

    protected $casts = ['quantity' => 'float', 'unit_cost' => 'float'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }
}
