<?php

namespace App\Support;

/** The system's own name and logo (sign-in page, sidebar, browser tab). Editable in School and clinic settings. */
class Brand
{
    public static function name(): string
    {
        return trim((string) Settings::get('system_name', 'School Clinic')) ?: 'School Clinic';
    }

    public static function logoUrl(): ?string
    {
        $path = (string) Settings::get('system_logo_path', '');

        return $path !== '' ? route('media.brand', basename($path)) : null;
    }
}
