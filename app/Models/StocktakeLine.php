<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StocktakeLine extends ChildModel
{
    public $timestamps = false;

    protected $casts = ['system_qty' => 'float', 'counted_qty' => 'float', 'variance' => 'float', 'unit_cost' => 'float'];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }
}
