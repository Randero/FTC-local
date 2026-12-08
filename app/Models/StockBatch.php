<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends ClinicModel
{
    protected $casts = [
        'manufactured_on' => 'date',
        'expires_on' => 'date',
        'quantity_received' => 'float',
        'quantity_remaining' => 'float',
        'unit_cost' => 'float',
        'is_quarantined' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    /** Can be dispensed: stock left, not quarantined, not past its expiry date. */
    public function scopeUsable(Builder $q): Builder
    {
        return $q->where('quantity_remaining', '>', 0)->where('is_quarantined', false)
            ->where(fn ($w) => $w->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()));
    }

    public function scopeExpired(Builder $q): Builder
    {
        return $q->whereNotNull('expires_on')->whereDate('expires_on', '<', today());
    }

    /** Earliest expiry first; batches with no expiry date last. */
    public function scopeFefo(Builder $q): Builder
    {
        return $q->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')->orderBy('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_on && $this->expires_on->lt(today());
    }

    public function daysToExpiry(): ?int
    {
        return $this->expires_on ? (int) today()->diffInDays($this->expires_on, false) : null;
    }

    /** 'expired' | 'd30' | 'd60' | 'd90' | 'ok' | 'none' */
    public function expiryBand(): string
    {
        $d = $this->daysToExpiry();
        if ($d === null) {
            return 'none';
        }
        if ($d < 0) {
            return 'expired';
        }
        foreach (array_reverse(\App\Support\Settings::expiryDays()) as $limit) {
            if ($d <= $limit) {
                return 'd'.$limit;
            }
        }

        return 'ok';
    }
}
