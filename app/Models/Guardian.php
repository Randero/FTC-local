<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends ChildModel
{
    use SoftDeletes;

    protected $casts = ['is_preferred' => 'boolean', 'is_emergency_contact' => 'boolean'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** Digits only, for tel: and WhatsApp links. Nigerian 080... numbers become +234... */
    public function dialNumber(?string $number = null): ?string
    {
        $n = preg_replace('/[^\d+]/', '', $number ?? $this->phone ?? '');
        if ($n === '') {
            return null;
        }
        if (str_starts_with($n, '0')) {
            $n = '+234'.substr($n, 1);
        }

        return $n;
    }
}
