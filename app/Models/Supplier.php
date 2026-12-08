<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends ClinicModel
{
    use SoftDeletes;

    protected $casts = ['is_active' => 'boolean'];

    public function receipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class);
    }
}
