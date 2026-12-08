<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class FirstAidKit extends ClinicModel
{
    protected $casts = ['last_checked_on' => 'date', 'is_active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(FirstAidKitItem::class);
    }

    public function restocks(): HasMany
    {
        return $this->hasMany(FirstAidRestock::class)->latest('restocked_on');
    }

    public function shortages(): int
    {
        return $this->items->filter(fn ($i) => $i->current_qty < $i->expected_qty)->count();
    }

    public function expiring(): int
    {
        return $this->items->filter(fn ($i) => $i->expires_on && $i->expires_on->lte(today()->addDays(60)))->count();
    }
}
