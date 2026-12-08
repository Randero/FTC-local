<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Scanned forms, lab results, hospital letters and immunisation cards. Stored on the private disk and served through a controller. */
class Attachment extends ClinicModel
{
    use SoftDeletes;

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function sizeLabel(): string
    {
        return $this->size_bytes >= 1048576 ? round($this->size_bytes / 1048576, 1).' MB' : max(1, round($this->size_bytes / 1024)).' KB';
    }
}
