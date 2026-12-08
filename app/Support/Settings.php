<?php

namespace App\Support;

use App\Models\School;
use App\Models\Setting;

/** Per-school key/value settings with config defaults, cached for the length of a request. */
class Settings
{
    protected static array $cache = [];

    public static function all(?int $schoolId = null): array
    {
        $schoolId ??= School::currentId();

        return self::$cache[$schoolId] ??= array_merge(
            config('clinic.defaults'),
            Setting::withoutGlobalScopes()->where('school_id', $schoolId)->pluck('value', 'key')->all()
        );
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all()[$key] ?? config("clinic.defaults.$key", $default);

        // keep numeric defaults numeric
        $fallback = config("clinic.defaults.$key");
        if (is_int($fallback) && is_numeric($value)) {
            return (int) $value;
        }

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value, ?int $schoolId = null): void
    {
        $schoolId ??= School::currentId();
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $schoolId, 'key' => $key],
            ['value' => is_array($value) ? implode(',', $value) : (string) $value]
        );
        unset(self::$cache[$schoolId]);
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /** "90,60,30" => [90, 60, 30] */
    public static function expiryDays(): array
    {
        return collect(explode(',', (string) self::get('expiry_alert_days')))
            ->map(fn ($d) => (int) trim($d))->filter()->sortDesc()->values()->all() ?: [90, 60, 30];
    }
}
