<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    protected $guarded = ['id'];

    /** The school every query is scoped to: the signed-in user's, otherwise the configured default. */
    public static function currentId(): int
    {
        return (int) (auth()->user()?->school_id ?: config('clinic.default_school_id'));
    }

    public static function current(): self
    {
        static $cache = [];
        $id = self::currentId();

        return $cache[$id] ??= self::query()->find($id) ?? new self(['name' => 'School Clinic']);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? route('media.brand', basename($this->logo_path)) : null;
    }
}
