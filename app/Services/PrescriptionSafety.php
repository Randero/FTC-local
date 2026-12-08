<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Patient;
use Illuminate\Support\Collection;

/**
 * Safety checks run while prescribing: allergy conflicts, duplicate drugs and doses above the weight-based safe limit.
 * Each warning is ['level' => 'danger'|'warning', 'type' => 'allergy'|'duplicate'|'dose', 'message' => string].
 */
class PrescriptionSafety
{
    /**
     * @param  Collection<int,Item>  $otherItems  other drugs already on this prescription or active for this patient
     */
    public function check(Patient $patient, Item $item, float $doseQty, int $dosesPerDay, ?float $weightKg, ?Collection $otherItems = null): array
    {
        $warnings = [];

        // 1. Allergies (any recorded allergy that names this drug, its brand or its class)
        foreach ($patient->allergies as $allergy) {
            if ($allergy->type !== 'drug' && ! $this->mentionsDrug($allergy->allergen, $item)) {
                continue;
            }
            if ($this->matches($allergy->allergen, $item)) {
                $warnings[] = [
                    'level' => 'danger',
                    'type' => 'allergy',
                    'message' => ucfirst($allergy->severity).' allergy on record: '.$allergy->allergen
                        .($allergy->reaction ? ' ('.$allergy->reaction.')' : '').'. '.$item->display_name.' may be unsafe.',
                ];
            }
        }

        // 2. Duplicate therapy
        foreach (($otherItems ?? collect()) as $other) {
            if ($other->id === $item->id) {
                $warnings[] = ['level' => 'warning', 'type' => 'duplicate', 'message' => $item->display_name.' is already prescribed or being taken.'];
            } elseif ($item->drug_class && $other->drug_class && strcasecmp($item->drug_class, $other->drug_class) === 0) {
                $warnings[] = ['level' => 'warning', 'type' => 'duplicate', 'message' => 'Same drug class ('.$item->drug_class.') as '.$other->display_name.'. Check for duplicate therapy.'];
            }
        }
        foreach ($patient->medications->where('is_active', true) as $med) {
            if ($this->matches($med->drug_name, $item)) {
                $warnings[] = ['level' => 'warning', 'type' => 'duplicate', 'message' => 'Already on long-term medication: '.$med->drug_name.'.'];
            }
        }

        // 3. Dose per kg
        if ($weightKg && $item->strength_mg) {
            $mgPerDose = $doseQty * $item->strength_mg;
            $perKg = $mgPerDose / $weightKg;
            if ($item->max_single_mg_per_kg && $perKg > $item->max_single_mg_per_kg + 0.001) {
                $warnings[] = [
                    'level' => 'danger', 'type' => 'dose',
                    'message' => sprintf('Single dose of %.1f mg/kg is above the safe limit of %.1f mg/kg for %.1f kg body weight.', $perKg, $item->max_single_mg_per_kg, $weightKg),
                ];
            }
            $dailyPerKg = $perKg * max(1, $dosesPerDay);
            if ($item->max_daily_mg_per_kg && $dailyPerKg > $item->max_daily_mg_per_kg + 0.001) {
                $warnings[] = [
                    'level' => 'danger', 'type' => 'dose',
                    'message' => sprintf('Daily dose of %.1f mg/kg is above the safe limit of %.1f mg/kg/day for %.1f kg body weight.', $dailyPerKg, $item->max_daily_mg_per_kg, $weightKg),
                ];
            }
        } elseif (! $weightKg && $item->strength_mg && ($item->max_single_mg_per_kg || $item->max_daily_mg_per_kg)) {
            $warnings[] = ['level' => 'warning', 'type' => 'dose', 'message' => 'No weight recorded: the dose could not be checked against the weight-based limit.'];
        }

        return $warnings;
    }

    /** Danger-level warnings (allergy conflict, dose above the safe limit) need a written override reason. */
    public function hasDanger(array $warnings): bool
    {
        return collect($warnings)->contains(fn ($w) => $w['level'] === 'danger');
    }

    /** Everyday allergy names mapped to the drug class they mean, so "sulfa" or "aspirin" catch the right drugs. */
    protected const ALIASES = [
        'sulfa' => 'sulfonamide', 'sulpha' => 'sulfonamide', 'sulphonamide' => 'sulfonamide', 'septrin' => 'sulfonamide', 'cotrimoxazole' => 'sulfonamide',
        'aspirin' => 'nsaid', 'ibuprofen' => 'nsaid', 'diclofenac' => 'nsaid', 'naproxen' => 'nsaid', 'brufen' => 'nsaid', 'nsaids' => 'nsaid',
        'penicillins' => 'penicillin', 'amoxil' => 'penicillin', 'augmentin' => 'penicillin', 'ampicillin' => 'penicillin', 'amoxicillin' => 'penicillin',
        'cephalosporins' => 'cephalosporin', 'ceftriaxone' => 'cephalosporin', 'quinolone' => 'fluoroquinolone', 'ciprofloxacin' => 'fluoroquinolone', 'macrolides' => 'macrolide',
        'artemether' => 'artemisinin', 'coartem' => 'artemisinin', 'artesunate' => 'artemisinin', 'iodine' => 'iodine', 'steroid' => 'corticosteroid', 'steroids' => 'corticosteroid',
    ];

    /** Names the allergen shares with the drug: same word, class, alias, or a common 5-letter stem. */
    public function matches(string $allergen, Item $item): bool
    {
        $a = $this->norm($allergen);
        if ($a === '') {
            return false;
        }
        $targets = array_filter([$this->norm($item->generic_name), $this->norm($item->brand_name), $this->norm($item->drug_class)]);

        // "Sulfa drugs" also means the sulfonamide class; "Aspirin" means NSAID cross-reactivity
        foreach (self::ALIASES as $word => $class) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/', $a) && in_array($class, $targets, true)) {
                return true;
            }
        }

        foreach ($targets as $t) {
            if (str_contains($t, $a) || str_contains($a, $t)) {
                return true;
            }
            if (strlen($a) >= 5 && strlen($t) >= 5 && substr($a, 0, 5) === substr($t, 0, 5)) {
                return true;
            }
        }

        return false;
    }

    protected function mentionsDrug(string $allergen, Item $item): bool
    {
        return $this->matches($allergen, $item);
    }

    protected function norm(?string $s): string
    {
        return trim(preg_replace('/[^a-z0-9 ]/', '', mb_strtolower((string) $s)));
    }
}
