<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A printed document that can be checked by scanning its QR code. Deliberately not audited: printing is audited already. */
class DocumentVerification extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['issued_at' => 'datetime', 'revoked_at' => 'datetime', 'last_checked_at' => 'datetime'];

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /** XXXX-XXXX-XXXX, as printed under the QR code. */
    public function displayCode(): string
    {
        return implode('-', str_split($this->code, 4));
    }
}
