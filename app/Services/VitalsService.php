<?php

namespace App\Services;

use App\Models\NormalRange;
use App\Models\School;
use App\Support\Lists;
use Illuminate\Support\Collection;

/** Compares vital signs with the school's age-based normal ranges and returns warnings. */
class VitalsService
{
    protected static array $cache = [];

    /** @return Collection<string, Collection<int, NormalRange>> parameter => ranges */
    public static function ranges(): Collection
    {
        return self::$cache[School::currentId()] ??= NormalRange::query()->get()->groupBy('parameter');
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /** min/max/label/unit per vital for a given age, used by the browser for live warnings while typing. */
    public static function forAge(?float $ageYears): array
    {
        $age = $ageYears ?? 14.0;
        $out = [];
        foreach (Lists::vitalParameters() as $param => [$label, $unit]) {
            $r = self::ranges()->get($param)?->first(fn ($x) => $age >= $x->age_min && $age <= $x->age_max);
            if ($r) {
                $out[$param] = ['min' => $r->min_value, 'max' => $r->max_value, 'label' => $label, 'unit' => $unit];
            }
        }

        return $out;
    }

    /**
     * @param  float|null  $ageYears  null falls back to a teenager
     * @param  array<string,mixed>  $values  keyed by vital column name
     * @return array<string,array{status:string,message:string,value:mixed}> only out-of-range values
     */
    public static function evaluate(?float $ageYears, array $values): array
    {
        $age = $ageYears ?? 14.0;
        $flags = [];

        foreach (Lists::vitalParameters() as $param => [$label, $unit]) {
            $value = $values[$param] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $range = self::ranges()->get($param)?->first(fn ($r) => $age >= $r->age_min && $age <= $r->age_max);
            if (! $range) {
                continue;
            }
            $v = (float) $value;
            if ($range->min_value !== null && $v < $range->min_value) {
                $flags[$param] = ['status' => 'low', 'value' => $value, 'message' => "$label $value $unit is below the normal range (".self::fmt($range).')'];
            } elseif ($range->max_value !== null && $v > $range->max_value) {
                $flags[$param] = ['status' => 'high', 'value' => $value, 'message' => "$label $value $unit is above the normal range (".self::fmt($range).')'];
            }
        }

        return $flags;
    }

    protected static function fmt(NormalRange $r): string
    {
        $min = $r->min_value !== null ? rtrim(rtrim(number_format($r->min_value, 1), '0'), '.') : '';
        $max = $r->max_value !== null ? rtrim(rtrim(number_format($r->max_value, 1), '0'), '.') : '';

        return match (true) {
            $min !== '' && $max !== '' => $min.'–'.$max,
            $min !== '' => "≥ $min",
            default => "≤ $max",
        };
    }

    /** A severity hint for the UI: critical values are shown in red and nudge the nurse to escalate. */
    public static function isCritical(array $values): bool
    {
        return (isset($values['spo2']) && $values['spo2'] !== '' && $values['spo2'] < 92)
            || (isset($values['temperature_c']) && $values['temperature_c'] !== '' && $values['temperature_c'] >= 39.5)
            || (isset($values['glucose_mgdl']) && $values['glucose_mgdl'] !== '' && ($values['glucose_mgdl'] < 54 || $values['glucose_mgdl'] > 300))
            || (isset($values['pain_score']) && $values['pain_score'] !== '' && $values['pain_score'] >= 8);
    }
}
