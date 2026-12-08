<?php

namespace App\Support;

/** Reads the inner markup of a bundled Lucide icon (resources/svg/<name>.svg). */
class Icons
{
    protected static array $cache = [];

    public static function inner(string $name): string
    {
        return self::$cache[$name] ??= self::load($name) ?? self::load('circle') ?? '';
    }

    protected static function load(string $name): ?string
    {
        $path = resource_path('svg/'.preg_replace('/[^a-z0-9-]/', '', $name).'.svg');
        if (! is_file($path)) {
            return null;
        }
        $svg = file_get_contents($path);

        return preg_match('/<svg[^>]*>(.*)<\/svg>/s', $svg, $m) ? trim($m[1]) : null;
    }
}
