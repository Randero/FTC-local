<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends ClinicModel
{
    use SoftDeletes;

    protected $casts = [
        'track_expiry' => 'boolean',
        'is_active' => 'boolean',
        'reorder_level' => 'float',
        'unit_cost' => 'float',
        'strength_mg' => 'float',
        'max_single_mg_per_kg' => 'float',
        'max_daily_mg_per_kg' => 'float',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $q : $q->where(function ($w) use ($term) {
            $like = '%'.$term.'%';
            $w->where('generic_name', 'like', $like)->orWhere('brand_name', 'like', $like)
                ->orWhere('category', 'like', $like)->orWhere('drug_class', 'like', $like);
        });
    }

    /** Adds `on_hand` (everything physically in stock) and `usable` (not expired, not quarantined). */
    public function scopeWithBalances(Builder $q): Builder
    {
        return $q->withSum('batches as on_hand', 'quantity_remaining')
            ->withSum(['batches as usable' => fn ($b) => $b->usable()], 'quantity_remaining')
            ->withMin(['batches as next_expiry' => fn ($b) => $b->where('quantity_remaining', '>', 0)->whereNotNull('expires_on')], 'expires_on');
    }

    public function getDisplayNameAttribute(): string
    {
        return trim($this->generic_name.($this->strength ? ' '.$this->strength : '').($this->form ? ' '.$this->form : ''));
    }

    public function getFullLabelAttribute(): string
    {
        return $this->display_name.($this->brand_name ? ' ('.$this->brand_name.')' : '');
    }

    /** Usable stock; uses the preloaded sum when withBalances() was applied. */
    public function usableQty(): float
    {
        return (float) ($this->usable ?? $this->batches()->usable()->sum('quantity_remaining'));
    }

    public function isLow(): bool
    {
        return $this->usableQty() <= $this->reorder_level;
    }
}
