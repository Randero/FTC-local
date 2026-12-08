<?php

namespace Database\Seeders;

use App\Models\Arm;
use App\Models\Bed;
use App\Models\ClinicalNote;
use App\Models\Complaint;
use App\Models\Consent;
use App\Models\Diagnosis;
use App\Models\Dispensing;
use App\Models\DutyRoster;
use App\Models\Emergency;
use App\Models\ExcuseSlip;
use App\Models\FirstAidKit;
use App\Models\Hospital;
use App\Models\HomeMedicine;
use App\Models\Hostel;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabTest;
use App\Models\House;
use App\Models\Immunisation;
use App\Models\Incident;
use App\Models\Item;
use App\Models\MedicationSchedule;
use App\Models\ParentContact;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Referral;
use App\Models\Requisition;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\ShiftHandover;
use App\Models\SickbayAdmission;
use App\Models\SickbayObservation;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\Term;
use App\Models\User;
use App\Models\VaccinationCampaign;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Models\VisitDiagnosis;
use App\Models\Vital;
use App\Models\Treatment;
use App\Models\RapidTest;
use App\Services\StockService;
use App\Services\VitalsService;
use App\Support\Audit;
use App\Support\Sequence;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Realistic sample data for trying the system out: staff for every role, ~180 students, three months of visits,
 * stock with batches (some low, some near expiry, some expired), sick bay stays, referrals and immunisations.
 * Run once on a fresh install:  php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    protected Collection $staff;

    protected StockService $stock;

    /** The real clock, captured before any Carbon::setTestNow() is used to back-date records. */
    protected Carbon $realNow;

    public function run(): void
    {
        Audit::disable();
        mt_srand(2026);
        $this->realNow = now();
        $this->stock = app(StockService::class);

        $this->staff();
        $patients = $this->students();
        $this->stockUp();
        $this->visits($patients);
        $this->sickBayToday($patients);
        $this->immunisations($patients);
        $this->laboratoryToday($patients);
        $this->extras($patients);

        Carbon::setTestNow();
        Audit::enable();
    }

    // ------------------------------------------------------------------ helpers
    protected function pick(array|Collection $list)
    {
        $list = is_array($list) ? array_values($list) : $list->values()->all();

        return $list[mt_rand(0, count($list) - 1)];
    }

    protected function chance(float $p): bool
    {
        return mt_rand(0, 9999) / 10000 < $p;
    }

    // -------------------------------------------------------------------- staff
    protected function staff(): void
    {
        // a fresh install starts with no houses or hostels; the demo students need some
        if (! House::withoutGlobalScopes()->exists()) {
            foreach ([['Blue House', '#2a78d6'], ['Green House', '#10b981'], ['Red House', '#ef4444'], ['Yellow House', '#f59e0b']] as [$n, $c]) {
                House::create(['name' => $n, 'colour' => $c]);
            }
        }
        if (! Hostel::withoutGlobalScopes()->exists()) {
            foreach ([['Boys Hostel A', 'male', 120], ['Boys Hostel B', 'male', 100], ['Girls Hostel A', 'female', 120], ['Girls Hostel B', 'female', 100]] as [$n, $g, $cap]) {
                Hostel::create(['name' => $n, 'gender' => $g, 'capacity' => $cap]);
            }
        }
        $roles = Role::query()->pluck('id', 'slug');
        $house = House::query()->first();
        $class = SchoolClass::query()->where('name', 'JSS2')->first();
        $people = [
            ['nurse', 'Mrs Ngozi Okafor', 'nurse@clinic.local', 'School Nurse'],
            ['nurse', 'Mr Sani Garba', 'nurse2@clinic.local', 'Night Nurse'],
            ['doctor', 'Dr Folake Adeyemi', 'doctor@clinic.local', 'Visiting Doctor'],
            ['lab_scientist', 'Mr Ifeanyi Obi', 'lab@clinic.local', 'Laboratory Scientist'],
            ['pharmacist', 'Mr Chidi Eze', 'pharmacy@clinic.local', 'Pharmacy Technician'],
            ['records_officer', 'Mrs Bimpe Lawal', 'records@clinic.local', 'Records Officer'],
            ['principal', 'Mrs Amina Danjuma', 'principal@clinic.local', 'Principal'],
            ['house_master', 'Mr Tunde Balogun', 'housemaster@clinic.local', 'House Master'],
            ['class_teacher', 'Miss Kemi Ojo', 'teacher@clinic.local', 'JSS2 Class Teacher'],
        ];
        $this->staff = collect();
        foreach ($people as [$slug, $name, $email, $title]) {
            $u = User::query()->firstOrCreate(['email' => $email], [
                'school_id' => 1, 'role_id' => $roles[$slug], 'name' => $name, 'job_title' => $title, 'phone' => '080'.mt_rand(10000000, 99999999),
                'password' => config('clinic.seed_password'), 'status' => 'active', 'must_change_password' => false, 'password_changed_at' => now(),
                'assigned_class_id' => $slug === 'class_teacher' ? $class?->id : null, 'assigned_house_id' => $slug === 'house_master' ? $house?->id : null,
            ]);
            $this->staff[$slug] = $this->staff->get($slug, $u);
        }
        $admin = User::query()->where('email', 'admin@clinic.local')->first();
        $admin?->forceFill(['must_change_password' => false])->save();
        $this->staff['super_admin'] = $admin;

        // restricted categories: the nurse and doctor are named
        foreach (['nurse', 'doctor'] as $slug) {
            foreach (array_keys(config('clinic.restricted_categories')) as $cat) {
                \DB::table('user_restricted_access')->insertOrIgnore(['user_id' => $this->staff[$slug]->id, 'category' => $cat]);
            }
        }
    }

    // ----------------------------------------------------------------- students
    protected function students(): Collection
    {
        if (Patient::query()->exists()) {
            return Patient::query()->where('type', 'student')->get();
        }
        $male = ['Chinedu', 'Emeka', 'Tunde', 'Ibrahim', 'Musa', 'Abubakar', 'Segun', 'Kelechi', 'Uche', 'Yusuf', 'Daniel', 'Samuel', 'David', 'Michael', 'Peter', 'Chidi', 'Ayo', 'Bola', 'Femi', 'Gbenga', 'Ismail', 'Jibril', 'Kingsley', 'Lanre', 'Nnamdi', 'Obinna', 'Sani', 'Tobi', 'Victor', 'Zaki'];
        $female = ['Amina', 'Blessing', 'Chioma', 'Fatima', 'Grace', 'Hauwa', 'Ife', 'Joy', 'Kemi', 'Ngozi', 'Zainab', 'Aisha', 'Bukola', 'Chiamaka', 'Damilola', 'Esther', 'Funke', 'Halima', 'Ijeoma', 'Khadija', 'Latifat', 'Mariam', 'Nkechi', 'Omolara', 'Patience', 'Rahma', 'Sade', 'Titi', 'Uju', 'Yetunde'];
        $sur = ['Adeyemi', 'Okafor', 'Bello', 'Ibrahim', 'Eze', 'Nwosu', 'Okonkwo', 'Abdullahi', 'Adebayo', 'Afolabi', 'Musa', 'Danjuma', 'Yakubu', 'Ogunleye', 'Olawale', 'Chukwu', 'Balogun', 'Suleiman', 'Okoro', 'Umar', 'Lawal', 'Hassan', 'Oladipo', 'Adewale', 'Mohammed', 'Onyeka', 'Salihu', 'Akande', 'Ojo', 'Okeke', 'Garba', 'Idris', 'Nnaji'];
        $relations = [['Mother', 'Mrs'], ['Father', 'Mr']];

        $classes = SchoolClass::query()->ordered()->get();
        $arms = Arm::query()->get();
        $houses = House::query()->get();
        $hostels = Hostel::query()->get();
        $session = \App\Models\AcademicSession::current();
        $n = 0;

        foreach ($classes as $class) {
            foreach ($arms as $arm) {
                foreach (range(1, 10) as $i) {
                    $n++;
                    $isMale = $i % 2 === 0;
                    $age = 10 + $class->level + mt_rand(0, 1);
                    $dob = now()->subYears($age)->subDays(mt_rand(0, 330));
                    $h = round(138 + ($age - 11) * 6.2 + mt_rand(-6, 7) + ($isMale && $age > 14 ? 5 : 0), 1);
                    $bmi = mt_rand(165, 225) / 10;
                    $boarding = $this->chance(0.65);
                    $last = $this->pick($sur);
                    $p = Patient::create([
                        'type' => 'student', 'admission_no' => sprintf('%d/%04d', (int) now()->format('Y') - $class->level + 1, $n),
                        'first_name' => $isMale ? $this->pick($male) : $this->pick($female), 'last_name' => $last, 'other_names' => $this->chance(0.35) ? $this->pick($isMale ? $male : $female) : null,
                        'date_of_birth' => $dob, 'gender' => $isMale ? 'male' : 'female', 'school_class_id' => $class->id, 'arm_id' => $arm->id, 'house_id' => $this->pick($houses)->id,
                        'residence' => $boarding ? 'boarding' : 'day', 'hostel_id' => $boarding ? $hostels->where('gender', $isMale ? 'male' : 'female')->random()->id : null,
                        'admission_session_id' => $session?->id,
                        'blood_group' => $this->pick(['O+', 'O+', 'O+', 'A+', 'A+', 'B+', 'B+', 'AB+', 'O-', 'A-']), 'genotype' => $this->pick(['AA', 'AA', 'AA', 'AA', 'AA', 'AS', 'AS', 'AS', 'SS', 'AC']),
                        'height_cm' => $h, 'weight_kg' => round($bmi * ($h / 100) ** 2, 1), 'status' => 'active',
                        'address' => mt_rand(1, 40).' '.$this->pick(['Market Road', 'Station Road', 'Ahmadu Bello Way', 'Unity Avenue', 'Church Street']).', '.$this->pick(['Gombe', 'Jos', 'Kaduna', 'Abuja', 'Bauchi']),
                    ]);
                    foreach ($this->chance(0.4) ? [0, 1] : [0] as $gi) {
                        $rel = $relations[$gi];
                        $p->guardians()->create([
                            'name' => $rel[1].' '.($gi === 0 ? $this->pick($female) : $this->pick($male)).' '.$last, 'relationship' => $rel[0], 'phone' => '080'.mt_rand(10000000, 99999999),
                            'email' => $this->chance(0.4) ? strtolower($last).mt_rand(1, 99).'@example.com' : null, 'is_preferred' => $gi === 0, 'is_emergency_contact' => true,
                            'family_hospital' => $this->chance(0.3) ? 'Sample General Hospital' : null,
                        ]);
                    }
                    if ($this->chance(0.92)) {
                        foreach (['treatment', 'emergency', 'medication'] as $t) {
                            $p->consents()->create(['type' => $t, 'is_granted' => $this->chance(0.97), 'signed_by' => $p->guardians()->first()->name, 'signed_on' => now()->subMonths(mt_rand(1, 14)), 'recorded_by' => $this->staff['records_officer']->id]);
                        }
                    }
                }
            }
        }

        $all = Patient::query()->where('type', 'student')->get();
        // allergies
        foreach ($all->random(22) as $p) {
            [$allergen, $reaction, $sev] = $this->pick([['Penicillin', 'Rash and swelling', 'severe'], ['Sulfonamides (sulfa drugs)', 'Skin rash', 'moderate'], ['Groundnut', 'Lip swelling, wheeze', 'severe'], ['Bee sting', 'Local swelling', 'moderate'],
                ['Egg', 'Vomiting', 'mild'], ['Ibuprofen', 'Wheeze', 'moderate'], ['Dust', 'Sneezing', 'mild'], ['Seafood', 'Hives', 'moderate'], ['Aspirin', 'Stomach pain', 'mild']]);
            $p->allergies()->create(['type' => in_array($allergen, ['Groundnut', 'Egg', 'Seafood', 'Dust', 'Bee sting']) ? ($allergen === 'Dust' || $allergen === 'Bee sting' ? 'other' : 'food') : 'drug', 'allergen' => $allergen, 'severity' => $sev, 'reaction' => $reaction, 'recorded_by' => $this->staff['nurse']->id]);
        }
        // one student with a severe penicillin allergy, so the prescribing warning can always be demonstrated
        $penicillin = $all->where('gender', 'male')->where('weight_kg', '>', 35)->first();
        $penicillin?->allergies()->create(['type' => 'drug', 'allergen' => 'Penicillin', 'severity' => 'severe', 'reaction' => 'Rash and facial swelling', 'recorded_by' => $this->staff['nurse']->id]);

        // chronic conditions
        foreach ($all->random(9) as $p) {
            $p->conditions()->create(['category' => 'asthma', 'name' => 'Asthma', 'is_serious' => $this->chance(0.5), 'is_active' => true, 'since_year' => now()->year - mt_rand(2, 8), 'recorded_by' => $this->staff['nurse']->id]);
        }
        foreach ($all->where('genotype', 'SS')->take(5) as $p) {
            $p->conditions()->create(['category' => 'sickle_cell', 'name' => 'Sickle cell disease (SS)', 'is_serious' => true, 'is_active' => true, 'since_year' => now()->year - 10, 'recorded_by' => $this->staff['nurse']->id]);
            $p->medications()->create(['drug_name' => 'Folic acid 5 mg', 'dose' => '1 tablet', 'frequency' => 'Once daily', 'indication' => 'Sickle cell', 'is_active' => true]);
        }
        foreach ($all->random(2) as $p) {
            $p->conditions()->create(['category' => 'epilepsy', 'name' => 'Epilepsy', 'is_serious' => true, 'is_active' => true, 'since_year' => now()->year - 4, 'recorded_by' => $this->staff['nurse']->id]);
        }
        $all->random(1)->first()->conditions()->create(['category' => 'diabetes', 'name' => 'Type 1 diabetes', 'is_serious' => true, 'is_active' => true, 'since_year' => now()->year - 3, 'recorded_by' => $this->staff['nurse']->id]);

        // a few staff patients
        foreach ([['Tunde', 'Balogun'], ['Kemi', 'Ojo']] as $i => [$f, $l]) {
            Patient::create(['type' => 'staff', 'staff_no' => 'STF-'.($i + 1), 'first_name' => $f, 'last_name' => $l, 'gender' => $i ? 'female' : 'male', 'date_of_birth' => now()->subYears(35), 'residence' => 'day', 'status' => 'active', 'phone' => '0803'.mt_rand(1000000, 9999999)]);
        }

        return $all;
    }

    // -------------------------------------------------------------------- stock
    protected function stockUp(): void
    {
        if (StockBatch::query()->exists()) {
            return;
        }
        $suppliers = Supplier::query()->pluck('id')->all();
        $pharm = $this->staff['pharmacist']->id;
        Carbon::setTestNow(now()->subDays(95));

        $lines = [];
        foreach (Item::query()->where('type', '!=', 'equipment')->get() as $item) {
            $base = $item->type === 'drug' ? max(600, $item->reorder_level * 12) : max(80, $item->reorder_level * 8);
            $lines[] = [
                'item_id' => $item->id, 'batch_no' => strtoupper(substr(md5($item->id.'a'), 0, 3)).mt_rand(1000, 9999), 'quantity' => $base,
                'unit_cost' => $item->unit_cost, 'manufactured_on' => now()->subMonths(4)->format('Y-m-d'),
                'expires_on' => $item->track_expiry ? now()->addMonths(mt_rand(10, 30))->format('Y-m-d') : null,
            ];
        }
        $this->stock->receive(['supplier_id' => $suppliers[0] ?? null, 'invoice_no' => 'INV-0001', 'received_on' => now()->format('Y-m-d'), 'notes' => 'Opening stock'], $lines, $pharm);

        // equipment as on-hand counts
        $eq = [];
        foreach (Item::query()->where('type', 'equipment')->get() as $item) {
            $eq[] = ['item_id' => $item->id, 'batch_no' => 'ASSET', 'quantity' => mt_rand(1, 3), 'unit_cost' => 0];
        }
        $this->stock->receive(['received_on' => now()->format('Y-m-d'), 'notes' => 'Equipment register'], $eq, $pharm);
        Carbon::setTestNow();
    }

    /** After the visits are done: create low, near-expiry and expired stock so the alerts have something to show. */
    protected function stockAlerts(): void
    {
        $pharm = $this->staff['pharmacist']->id;
        $byName = fn (string $g, ?string $form = null) => Item::query()->where('generic_name', $g)->when($form, fn ($q) => $q->where('form', $form))->first();

        // near expiry and expired batches
        foreach ([['Paracetamol', 'tablet', 28, 150], ['Amoxicillin', null, 52, 120], ['Cetirizine', null, 84, 60], ['Metronidazole', null, 18, 80]] as [$g, $f, $days, $qty]) {
            if ($i = $byName($g, $f)) {
                StockBatch::create(['item_id' => $i->id, 'batch_no' => 'NE'.mt_rand(100, 999), 'manufactured_on' => now()->subYear(), 'expires_on' => now()->addDays($days), 'quantity_received' => $qty, 'quantity_remaining' => $qty, 'unit_cost' => $i->unit_cost, 'supplier_id' => Supplier::query()->value('id')]);
            }
        }
        foreach ([['Ibuprofen', null, 14], ['Hydrocortisone', 'cream', 6]] as [$g, $f, $qty]) {
            if ($i = $byName($g, $f)) {
                $b = StockBatch::create(['item_id' => $i->id, 'batch_no' => 'EXP'.mt_rand(100, 999), 'manufactured_on' => now()->subYears(2), 'expires_on' => now()->subDays(mt_rand(5, 40)), 'quantity_received' => $qty, 'quantity_remaining' => $qty, 'unit_cost' => $i->unit_cost, 'supplier_id' => Supplier::query()->value('id')]);
                $this->stock->record($i->id, $b->id, 'received', $qty, 'Received', null, $pharm);
            }
        }

        // drive a handful of items below their reorder level
        foreach (['Artemether/Lumefantrine', 'Oral rehydration salts', 'Ciprofloxacin', 'Malaria RDT kit', 'Disposable gloves (box of 100)', 'Salbutamol'] as $g) {
            if ($i = $byName($g)) {
                $left = (float) $i->batches()->usable()->sum('quantity_remaining');
                $target = max(0, floor($i->reorder_level * 0.6));
                if ($left > $target) {
                    $this->stock->take($i, $left - $target, 'damaged', 'Breakage and wastage (demo data)', null, $pharm);
                }
            }
        }
        if ($i = $byName('Adrenaline (epinephrine)')) {
            $this->stock->take($i, (float) $i->batches()->usable()->sum('quantity_remaining'), 'adjusted', 'Used in emergency, awaiting resupply (demo data)', null, $pharm);
        }
    }

    // -------------------------------------------------------------------- visits
    /** [complaint => [weight, [[diagnosis, weight], ...], [drugs...]]] drugs: [generic, form|null, dose, freq, days] */
    protected function playbook(): array
    {
        return [
            'Fever' => [18, [['Malaria (Plasmodium falciparum)', 6], ['Typhoid fever', 1.5], ['Fever, unspecified', 2], ['Influenza', 1]], 'malaria'],
            'Headache' => [14, [['Headache', 6], ['Malaria (Plasmodium falciparum)', 2], ['Migraine', 1]], 'analgesic'],
            'Abdominal pain' => [10, [['Gastritis', 4], ['Abdominal pain', 3], ['Gastroenteritis (infectious diarrhoea)', 2]], 'gastric'],
            'Diarrhoea' => [5, [['Gastroenteritis (infectious diarrhoea)', 1]], 'gastro'],
            'Vomiting' => [4, [['Gastroenteritis (infectious diarrhoea)', 2], ['Malaria (Plasmodium falciparum)', 1]], 'gastro'],
            'Cough' => [9, [['Upper respiratory tract infection (URTI)', 5], ['Acute bronchitis', 1], ['Common cold (acute nasopharyngitis)', 2]], 'uri'],
            'Sore throat' => [6, [['Acute pharyngitis', 2], ['Acute tonsillitis', 2], ['Upper respiratory tract infection (URTI)', 3]], 'uri'],
            'Catarrh / runny nose' => [5, [['Allergic rhinitis', 3], ['Common cold (acute nasopharyngitis)', 3]], 'allergy'],
            'Wound / cut' => [7, [['Open wound of wrist / hand', 3], ['Injury, unspecified', 2], ['Open wound of foot', 2]], 'wound'],
            'Sprain / twisted ankle' => [4, [['Sprain of ankle', 1]], 'sprain'],
            'Sports injury' => [4, [['Injury, unspecified', 2], ['Superficial injury (bruise / abrasion)', 2]], 'sprain'],
            'Skin rash / itching' => [6, [['Scabies', 3], ['Skin infection, local', 2], ['Dermatitis, unspecified', 1]], 'skin'],
            'Menstrual cramps' => [6, [['Dysmenorrhoea', 1]], 'period'],
            'Eye pain / redness' => [2, [['Conjunctivitis', 1]], 'eye'],
            'Toothache' => [2, [['Toothache', 1]], 'analgesic'],
            'Asthma attack' => [2, [['Asthma', 1]], 'asthma'],
            'Dizziness' => [2, [['Dizziness', 2], ['Anaemia, unspecified', 1]], 'none'],
            'Body pains' => [4, [['Myalgia (muscle pain)', 2], ['Malaria (Plasmodium falciparum)', 2]], 'malaria'],
        ];
    }

    protected function regimen(string $kind, float $weight): array
    {
        $act = $weight < 15 ? 1 : ($weight < 25 ? 2 : ($weight < 35 ? 3 : 4));

        return match ($kind) {
            'malaria' => [['Artemether/Lumefantrine', null, $act, 'BD', 3], ['Paracetamol', 'tablet', $weight < 40 ? 1 : 2, 'TDS', 3]],
            'analgesic' => [['Paracetamol', 'tablet', $weight < 40 ? 1 : 2, 'TDS', 2]],
            'gastric' => [['Aluminium/Magnesium hydroxide', null, 10, 'TDS', 3], ['Hyoscine butylbromide', null, 1, 'TDS', 2]],
            'gastro' => [['Oral rehydration salts', null, 1, 'QDS', 3], ['Zinc sulphate', null, 1, 'OD', 10]],
            'uri' => [['Amoxicillin', null, 1, 'TDS', 5], ['Paracetamol', 'tablet', 1, 'TDS', 3], ['Chlorpheniramine', null, 1, 'BD', 3]],
            'allergy' => [['Cetirizine', null, 1, 'OD', 5]],
            'wound' => [['Paracetamol', 'tablet', 1, 'TDS', 2]],
            'sprain' => [['Ibuprofen', null, 1, 'TDS', 3]],
            'skin' => [['Benzyl benzoate', null, 1, 'OD', 3]],
            'period' => [['Ibuprofen', null, 1, 'TDS', 3]],
            'eye' => [['Chloramphenicol', null, 1, 'QDS', 5]],
            'asthma' => [['Salbutamol', 'inhaler', 2, 'STAT', 1]],
            default => [],
        };
    }

    protected function visits(Collection $patients): void
    {
        if (Visit::query()->exists()) {
            return;
        }
        $play = $this->playbook();
        $weights = collect($play)->map(fn ($v) => $v[0]);
        $totalW = $weights->sum();
        $diagnoses = Diagnosis::query()->get()->keyBy('name');
        $items = Item::query()->get();
        $pharm = $this->staff['pharmacist']->id;
        $terms = Term::query()->get();

        // frequent visitors
        $frequent = $patients->random(4);
        // 74 days of clinic days, Monday-Friday heavy
        $plan = [];
        for ($d = 74; $d >= 0; $d--) {
            $day = now()->subDays($d)->startOfDay();
            if ($day->isSunday() || ($day->isSaturday() && $this->chance(0.7))) {
                continue;
            }
            $count = $d === 0 ? 11 : mt_rand(2, 9) + ($day->isMonday() ? 2 : 0);
            for ($k = 0; $k < $count; $k++) {
                $arrive = $day->copy()->setTime(mt_rand(7, 16), mt_rand(0, 59));
                if ($d === 0 && $arrive->gt(now()->subMinutes(10))) {
                    $arrive = now()->subMinutes(mt_rand(15, 200));
                }
                $plan[] = $arrive;
            }
        }
        sort($plan);

        $nurse = $this->staff['nurse'];
        $doctor = $this->staff['doctor'];
        $todayOpen = 0;

        foreach ($plan as $arrived) {
            Carbon::setTestNow($arrived);
            $isToday = $arrived->isSameDay($this->realNow);
            $patient = (! $isToday && $this->chance(0.08)) ? $frequent->random() : $patients->random();
            $pick = mt_rand(1, (int) $totalW);
            $acc = 0;
            $complaint = 'Fever';
            foreach ($weights as $c => $w) {
                $acc += $w;
                if ($pick <= $acc) {
                    $complaint = $c;
                    break;
                }
            }
            if ($complaint === 'Menstrual cramps' && $patient->gender !== 'female') {
                $complaint = 'Headache';
            }
            [, $dxPool, $kind] = $play[$complaint];
            $dxName = collect($dxPool)->flatMap(fn ($p) => array_fill(0, (int) ($p[1] * 2), $p[0]))->random();
            $dx = $diagnoses[$dxName] ?? $diagnoses->first();

            $priority = $complaint === 'Asthma attack' ? 'urgent' : ($this->chance(0.04) ? 'emergency' : ($this->chance(0.12) ? 'urgent' : 'routine'));
            $term = $terms->first(fn ($t) => $arrived->between($t->starts_on->copy()->startOfDay(), $t->ends_on->copy()->endOfDay()));

            // today's last few visits stay open so the queue is alive
            $openState = null;
            if ($isToday && $todayOpen < 5 && $arrived->gt($this->realNow->copy()->subMinutes(75))) {
                $openState = ['waiting', 'waiting', 'in_triage', 'with_clinician', 'waiting'][$todayOpen];
                $todayOpen++;
            }

            $visit = Visit::create([
                'visit_no' => Sequence::next('visit_no', 'V', 6), 'patient_id' => $patient->id, 'academic_session_id' => $term?->academic_session_id, 'term_id' => $term?->id,
                'arrived_at' => $arrived, 'sent_by' => $this->pick(['self', 'self', 'teacher', 'teacher', 'house_master', 'parent']), 'sent_by_name' => $this->chance(0.4) ? $this->pick(['Mr Balogun', 'Mrs Ojo', 'Miss Eze', 'Mr Sani']) : null,
                'priority' => $priority, 'status' => $openState ?? 'completed', 'complaint' => $complaint, 'created_by' => $nurse->id, 'attended_by' => $openState === 'waiting' ? null : $nurse->id,
                'called_at' => $openState === 'waiting' ? null : $arrived->copy()->addMinutes(mt_rand(3, 25)),
            ]);

            if ($openState === 'waiting') {
                continue;
            }

            // vital signs
            $feverish = in_array($complaint, ['Fever', 'Body pains']) || ($dx->name === 'Malaria (Plasmodium falciparum)');
            $temp = $feverish ? mt_rand(380, 402) / 10 : mt_rand(363, 374) / 10;
            $values = [
                'temperature_c' => $temp, 'pulse' => mt_rand(66, 96) + ($feverish ? mt_rand(8, 24) : 0), 'resp_rate' => mt_rand(14, 20), 'spo2' => $complaint === 'Asthma attack' ? mt_rand(90, 95) : mt_rand(96, 99),
                'systolic' => mt_rand(98, 118), 'diastolic' => mt_rand(60, 76), 'pain_score' => $this->chance(0.6) ? mt_rand(2, 7) : mt_rand(0, 2), 'weight_kg' => $patient->weight_kg,
            ];
            Vital::create($values + ['patient_id' => $patient->id, 'visit_id' => $visit->id, 'recorded_at' => $arrived->copy()->addMinutes(mt_rand(4, 15)), 'flags' => VitalsService::evaluate($patient->age, $values) ?: null, 'recorded_by' => $nurse->id]);

            if ($openState === 'in_triage') {
                continue;
            }

            // consultation note
            $author = $this->chance(0.28) ? $doctor : $nurse;
            ClinicalNote::create([
                'visit_id' => $visit->id, 'patient_id' => $patient->id, 'kind' => $author->id === $doctor->id ? 'doctor' : 'nurse', 'author_id' => $author->id,
                'history' => "Presented with $complaint".($feverish ? ' for '.mt_rand(1, 3).' days with chills.' : '.'),
                'examination' => $feverish ? 'Febrile, no neck stiffness, chest clear.' : 'Alert and comfortable. No acute distress.',
                'subjective' => "Complains of ".strtolower($complaint).'.', 'objective' => 'Temp '.$temp.' °C, pulse '.$values['pulse'].'/min, SpO₂ '.$values['spo2'].'%.',
                'assessment' => $dx->name, 'plan' => 'Treat as below. Advise rest and fluids. Return if not improving.',
                'reviewed_by' => ($author->id === $nurse->id && $this->chance(0.3)) ? $doctor->id : null, 'reviewed_at' => null,
            ]);
            VisitDiagnosis::create(['visit_id' => $visit->id, 'diagnosis_id' => $dx->id, 'type' => 'primary', 'created_by' => $author->id]);

            if ($dx->name === 'Malaria (Plasmodium falciparum)' || $complaint === 'Fever') {
                RapidTest::create(['visit_id' => $visit->id, 'patient_id' => $patient->id, 'test' => 'malaria_rdt', 'result' => $dx->name === 'Malaria (Plasmodium falciparum)' ? 'positive' : 'negative', 'performed_by' => $nurse->id, 'performed_at' => $arrived->copy()->addMinutes(12)]);
            }
            if (($dx->name === 'Malaria (Plasmodium falciparum)' || $complaint === 'Fever') && $this->chance(0.45)) {
                $this->labRequest($visit, $patient, $nurse, $arrived->copy()->addMinutes(10), array_filter(['Malaria rapid test (RDT)', $this->chance(0.4) ? 'Haemoglobin' : null]), true, $dx->name === 'Malaria (Plasmodium falciparum)' ? 'Positive' : 'Negative');
            }
            if ($kind === 'wound') {
                Treatment::create(['visit_id' => $visit->id, 'patient_id' => $patient->id, 'type' => 'dressing', 'description' => 'Wound cleaned with saline and povidone iodine, dressed', 'given_by' => $nurse->id, 'given_at' => $arrived->copy()->addMinutes(20)]);
            }
            if ($openState === 'with_clinician') {
                continue;
            }

            // prescription and dispensing
            $regimen = $this->regimen($kind, (float) ($patient->weight_kg ?? 45));
            if ($regimen && $this->chance(0.85)) {
                $rx = Prescription::create(['rx_no' => Sequence::next('rx_no', 'RX', 5, true), 'visit_id' => $visit->id, 'patient_id' => $patient->id, 'prescribed_by' => $author->id, 'status' => 'dispensed', 'weight_kg' => $patient->weight_kg]);
                foreach ($regimen as [$g, $form, $dose, $freq, $days]) {
                    $item = $items->first(fn ($i) => $i->generic_name === $g && (! $form || $i->form === $form));
                    if (! $item) {
                        continue;
                    }
                    $perDay = config('clinic.frequencies')[$freq]['per_day'];
                    $qty = $item->form === 'inhaler' ? 1 : $dose * $perDay * $days;
                    $pi = $rx->items()->create(['item_id' => $item->id, 'dose_qty' => $dose, 'frequency' => $freq, 'doses_per_day' => $perDay, 'route' => $item->form === 'inhaler' ? 'inhaled' : 'oral', 'duration_days' => $days, 'quantity' => $qty, 'quantity_dispensed' => $qty, 'status' => 'dispensed']);
                    try {
                        foreach ($this->stock->take($item, $qty, 'dispensed', "Prescription {$rx->rx_no} for {$patient->full_name}", $pi, $pharm) as $a) {
                            Dispensing::create(['prescription_item_id' => $pi->id, 'patient_id' => $patient->id, 'visit_id' => $visit->id, 'item_id' => $item->id, 'batch_id' => $a['batch']->id, 'quantity' => $a['quantity'], 'dispensed_by' => $pharm, 'dispensed_at' => $arrived->copy()->addMinutes(mt_rand(25, 45))]);
                        }
                    } catch (\RuntimeException) {
                        $pi->update(['quantity_dispensed' => 0, 'status' => 'pending']);
                        $rx->update(['status' => 'pending']);
                    }
                }
            }

            // outcome
            $boarder = $patient->residence === 'boarding';
            $r = mt_rand(1, 100);
            $outcome = match (true) {
                $r <= 56 => 'returned_to_class', $r <= 68 => $boarder ? 'rest_in_hostel' : 'sent_home', $r <= 84 => 'sent_home', $r <= 93 => 'admitted', default => 'referred',
            };
            if ($isToday && $outcome === 'admitted') {
                $outcome = 'returned_to_class'; // today's admissions are created deliberately in sickBayToday()
            }
            $followUp = $this->chance(0.22) && $outcome !== 'referred' ? $arrived->copy()->addDays(mt_rand(2, 5)) : null;
            $visit->update([
                'outcome' => $outcome, 'status' => 'completed', 'completed_at' => $arrived->copy()->addMinutes(mt_rand(30, 70)),
                'follow_up_date' => $followUp?->toDateString(), 'follow_up_notes' => $followUp ? 'Review symptoms' : null,
                'follow_up_done_at' => ($followUp && $followUp->lt($this->realNow) && $this->chance(0.55)) ? $followUp->copy()->addHours(3) : null,
            ]);

            if (in_array($outcome, ['sent_home', 'rest_in_hostel']) || $this->chance(0.1)) {
                ExcuseSlip::create(['slip_no' => Sequence::next('slip_no', 'EX', 5, true), 'visit_id' => $visit->id, 'patient_id' => $patient->id, 'type' => $this->pick(['class', 'class', 'sports', 'all_activities']),
                    'from_date' => $arrived->toDateString(), 'to_date' => $arrived->copy()->addDays(mt_rand(0, 3))->toDateString(), 'reason' => 'Medical: seen at the school clinic', 'issued_by' => $nurse->id]);
            }
            if (in_array($outcome, ['sent_home', 'admitted', 'referred']) && $g = $patient->guardians()->first()) {
                ParentContact::create(['patient_id' => $patient->id, 'visit_id' => $visit->id, 'guardian_id' => $g->id, 'method' => $this->pick(['phone_call', 'phone_call', 'sms', 'whatsapp']), 'purpose' => $outcome === 'sent_home' ? 'Student sent home' : ucfirst($outcome),
                    'message' => 'Informed that '.$patient->first_name.' was seen at the clinic.', 'outcome' => 'Parent informed', 'contacted_by' => $nurse->id, 'contacted_at' => $arrived->copy()->addMinutes(35)]);
            }

            if ($outcome === 'admitted') {
                $this->pastAdmission($visit, $patient, $arrived);
            }
            if ($outcome === 'referred') {
                $this->referral($visit, $patient, $arrived);
            }
        }
        Carbon::setTestNow();
        $this->stockAlerts();

        // the doctor has not yet reviewed the most recent nurse notes
        ClinicalNote::query()->where('kind', 'nurse')->whereNotNull('reviewed_by')->update(['reviewed_at' => now()->subDay()]);
    }

    /** One laboratory request with its tests; completed requests get believable results. */
    protected function labRequest(?Visit $visit, Patient $patient, User $by, Carbon $at, array $names, bool $complete, ?string $malaria = null, string $priority = 'routine'): void
    {
        $tests = LabTest::query()->whereIn('name', $names)->get();
        if ($tests->isEmpty()) {
            return;
        }
        $request = LabRequest::create([
            'request_no' => Sequence::next('lab_no', 'LAB', 5, true), 'patient_id' => $patient->id, 'visit_id' => $visit?->id, 'requested_by' => $by->id,
            'priority' => $priority, 'clinical_notes' => 'Fever, suspected malaria', 'status' => $complete ? 'completed' : 'requested', 'requested_at' => $at,
            'collected_at' => $complete ? $at->copy()->addMinutes(5) : null, 'collected_by' => $complete ? $by->id : null, 'completed_at' => $complete ? $at->copy()->addMinutes(25) : null,
        ]);
        $lab = User::query()->where('email', 'lab@clinic.local')->first() ?? $by;
        foreach ($tests as $test) {
            $row = ['lab_request_id' => $request->id, 'lab_test_id' => $test->id];
            if ($complete) {
                $value = match ($test->name) {
                    'Malaria rapid test (RDT)' => $malaria ?? 'Negative',
                    'Haemoglobin' => (string) (mt_rand(95, 148) / 10),
                    'Random blood glucose' => (string) mt_rand(78, 135),
                    default => (string) ($test->ref_text ?: 'Done'),
                };
                [$numeric, $flag] = $test->interpret($value);
                $row += ['result_value' => $value, 'result_numeric' => $numeric, 'flag' => $flag, 'resulted_by' => $lab->id, 'resulted_at' => $at->copy()->addMinutes(25)];
            }
            LabRequestItem::create($row);
        }
    }

    /** A few requests in the laboratory queue today, so the screen is not empty in the demo. */
    protected function laboratoryToday(Collection $patients): void
    {
        $nurse = User::query()->where('email', 'nurse@clinic.local')->first();
        if (! $nurse || $patients->count() < 6) {
            return;
        }
        $now = $this->realNow->copy();
        $sets = [
            [['Malaria rapid test (RDT)'], false, 'routine', 25], [['Haemoglobin', 'Random blood glucose'], false, 'urgent', 12],
            [['Urine protein', 'Urine glucose', 'Urine nitrite'], false, 'routine', 40], [['Pregnancy test (urine)'], true, 'routine', 90],
            [['Malaria rapid test (RDT)', 'Typhoid rapid test'], true, 'routine', 120],
        ];
        foreach ($sets as $i => [$names, $complete, $priority, $minutesAgo]) {
            Carbon::setTestNow($now);
            $this->labRequest(null, $patients->values()->get($i + 3), $nurse, $now->copy()->subMinutes($minutesAgo), $names, $complete, $i === 4 ? 'Positive' : 'Negative', $priority);
        }
    }

    protected function bedFor(Patient $patient)
    {
        $busy = SickbayAdmission::query()->where('status', 'admitted')->pluck('bed_id')->all();
        $ward = $patient->gender === 'female' ? 'Female Ward' : 'Male Ward';

        return Bed::query()->whereHas('ward', fn ($w) => $w->where('name', $ward))->whereNotIn('id', $busy)->first();
    }

    protected function pastAdmission(Visit $visit, Patient $patient, Carbon $arrived): void
    {
        $nurse = $this->staff['nurse'];
        $hours = mt_rand(6, 52);
        $admitted = $arrived->copy()->addMinutes(40);
        $bed = $this->bedFor($patient);
        $a = SickbayAdmission::create([
            'admission_no' => Sequence::next('admission_no', 'ADM', 5, true), 'patient_id' => $patient->id, 'visit_id' => $visit->id, 'bed_id' => $bed?->id,
            'admitted_at' => $admitted, 'reason' => $visit->complaint.' for observation and rehydration', 'admitted_by' => $nurse->id, 'status' => 'discharged', 'obs_interval_minutes' => 240,
            'discharged_at' => $admitted->copy()->addHours($hours), 'discharged_by' => $nurse->id, 'discharge_outcome' => $this->pick(['returned_to_class', 'returned_to_class', 'sent_home']),
            'discharge_summary' => 'Improved with treatment. Advised rest and fluids.',
        ]);
        for ($t = 0; $t < min(4, intdiv($hours, 4) + 1); $t++) {
            $at = $admitted->copy()->addHours($t * 4);
            $values = ['temperature_c' => max(36.4, 39.2 - $t * 0.7 + mt_rand(-3, 3) / 10), 'pulse' => max(66, 108 - $t * 8), 'resp_rate' => mt_rand(16, 22), 'spo2' => mt_rand(96, 99)];
            $v = Vital::create($values + ['patient_id' => $patient->id, 'sickbay_admission_id' => $a->id, 'visit_id' => $visit->id, 'recorded_at' => $at, 'flags' => VitalsService::evaluate($patient->age, $values) ?: null, 'recorded_by' => $nurse->id]);
            SickbayObservation::create(['sickbay_admission_id' => $a->id, 'vital_id' => $v->id, 'observed_at' => $at, 'meal' => $this->pick(['partial', 'full', 'none']), 'fluid_intake_ml' => mt_rand(200, 600), 'notes' => 'Resting. Taking fluids.', 'recorded_by' => $nurse->id]);
        }
    }

    protected function referral(Visit $visit, Patient $patient, Carbon $arrived): void
    {
        $h = Hospital::query()->inRandomOrder()->first();
        $age = $arrived->diffInDays($this->realNow);
        $status = $age > 20 ? 'closed' : ($age > 6 ? $this->pick(['returned', 'discharged', 'admitted']) : $this->pick(['pending', 'attended']));
        Referral::create([
            'referral_no' => Sequence::next('referral_no', 'REF', 5, true), 'visit_id' => $visit->id, 'patient_id' => $patient->id, 'hospital_id' => $h->id, 'urgency' => $this->pick(['urgent', 'urgent', 'emergency', 'routine']),
            'reason' => $visit->complaint.' not responding to treatment', 'findings' => 'Febrile, vitals recorded at the clinic.', 'treatment_given' => 'Paracetamol and oral fluids given.', 'referred_by' => $this->staff['doctor']->id, 'referred_at' => $arrived->copy()->addHour(),
            'transport' => $this->pick(['school_vehicle', 'ambulance', 'parent']), 'escort_name' => 'Mr Sani Garba', 'parent_notified' => true, 'parent_notified_at' => $arrived->copy()->addMinutes(50), 'parent_notified_by' => $this->staff['nurse']->id, 'parent_notified_how' => 'Phone call',
            'status' => $status, 'hospital_diagnosis' => in_array($status, ['pending', 'attended']) ? null : $this->pick(['Severe malaria', 'Acute appendicitis', 'Pneumonia', 'Gastroenteritis with dehydration']),
            'returned_on' => in_array($status, ['returned', 'closed']) ? $arrived->copy()->addDays(mt_rand(2, 6))->toDateString() : null,
        ]);
    }

    // ---------------------------------------------------------------- sick bay now
    protected function sickBayToday(Collection $patients): void
    {
        Carbon::setTestNow();
        if (SickbayAdmission::query()->where('status', 'admitted')->exists()) {
            return;
        }
        $nurse = $this->staff['nurse'];
        $cases = [[now()->subHours(31), 'Malaria with vomiting: IV fluids and observation'], [now()->subHours(9), 'High fever 39.4 °C, for observation'], [now()->subHours(3), 'Asthma attack, recovering, observation after nebulisation']];

        foreach ($cases as $i => [$at, $reason]) {
            $patient = $patients->where('residence', 'boarding')->random();
            $visit = Visit::create([
                'visit_no' => Sequence::next('visit_no', 'V', 6), 'patient_id' => $patient->id, 'term_id' => Term::current()?->id, 'arrived_at' => $at->copy()->subMinutes(30), 'sent_by' => 'house_master', 'priority' => 'urgent',
                'status' => 'completed', 'complaint' => $this->pick(['Fever', 'Fever', 'Asthma attack']), 'outcome' => 'admitted', 'completed_at' => $at, 'attended_by' => $nurse->id, 'created_by' => $nurse->id,
            ]);
            $bed = $this->bedFor($patient);
            $a = SickbayAdmission::create(['admission_no' => Sequence::next('admission_no', 'ADM', 5, true), 'patient_id' => $patient->id, 'visit_id' => $visit->id, 'bed_id' => $bed?->id, 'admitted_at' => $at, 'reason' => $reason, 'admitted_by' => $nurse->id, 'status' => 'admitted', 'obs_interval_minutes' => 240]);
            $hours = (int) $at->diffInHours(now());
            for ($t = 0; $t <= intdiv($hours, 4); $t++) {
                $when = $at->copy()->addHours($t * 4);
                $values = ['temperature_c' => max(36.8, 39.4 - $t * 0.5), 'pulse' => max(70, 112 - $t * 6), 'resp_rate' => 18, 'spo2' => 97];
                $v = Vital::create($values + ['patient_id' => $patient->id, 'sickbay_admission_id' => $a->id, 'visit_id' => $visit->id, 'recorded_at' => $when, 'flags' => VitalsService::evaluate($patient->age, $values) ?: null, 'recorded_by' => $nurse->id]);
                SickbayObservation::create(['sickbay_admission_id' => $a->id, 'vital_id' => $v->id, 'observed_at' => $when, 'meal' => 'partial', 'fluid_intake_ml' => 350, 'notes' => 'Comfortable, taking oral fluids.', 'recorded_by' => $nurse->id]);
            }
            if ($i === 0) {
                $s = MedicationSchedule::create(['patient_id' => $patient->id, 'visit_id' => $visit->id, 'sickbay_admission_id' => $a->id, 'drug_name' => 'Artemether/Lumefantrine 20/120 mg tablet', 'dose' => '4 tablets', 'route' => 'oral', 'times' => ['08:00', '20:00'], 'starts_on' => today()->subDay(), 'ends_on' => today()->addDay(), 'source' => 'clinic', 'is_active' => true, 'created_by' => $nurse->id]);
                $s->generateDoses();
                $s->administrations()->where('scheduled_at', '<', now()->subHours(3))->get()->each(fn ($d) => $d->update(['status' => 'given', 'administered_at' => $d->scheduled_at->copy()->addMinutes(5), 'administered_by' => $nurse->id]));
            }
        }
    }

    // ------------------------------------------------------------ immunisations
    protected function immunisations(Collection $patients): void
    {
        if (Immunisation::query()->exists()) {
            return;
        }
        $v = Vaccine::query()->get()->keyBy('name');
        $nurse = $this->staff['nurse'];
        foreach ($patients as $p) {
            foreach ([['Tetanus-diphtheria (Td)', 0.75], ['Hepatitis B', 0.55], ['Meningitis (MenACWY / MenAfriVac)', 0.6], ['Yellow fever', 0.65]] as [$name, $prob]) {
                if (! $this->chance($prob) || ! isset($v[$name])) {
                    continue;
                }
                $vac = $v[$name];
                $doses = $vac->doses_required > 1 ? mt_rand(1, $vac->doses_required) : 1;
                $start = now()->subMonths(mt_rand(5, 60));
                for ($d = 1; $d <= $doses; $d++) {
                    $given = $start->copy()->addDays(($d - 1) * ($vac->interval_days ?? 0));
                    if ($given->isFuture()) {
                        break;
                    }
                    Immunisation::create(['patient_id' => $p->id, 'vaccine_id' => $vac->id, 'dose_number' => $d, 'given_on' => $given, 'batch_no' => 'B'.mt_rand(1000, 9999), 'site' => 'Left arm', 'given_by' => $nurse->id, 'given_by_name' => $nurse->name, 'source' => $this->pick(['clinic', 'home_card']),
                        'next_due_on' => $d < $vac->doses_required && $vac->interval_days ? $given->copy()->addDays($vac->interval_days) : null]);
                }
            }
        }
        $hpv = $v['HPV'] ?? null;
        if ($hpv) {
            $campaign = VaccinationCampaign::create(['name' => 'HPV vaccination, JSS1 girls', 'vaccine_id' => $hpv->id, 'campaign_date' => now()->subDays(40), 'target_group' => 'JSS1 girls', 'status' => 'ongoing', 'created_by' => $nurse->id]);
            foreach ($patients->where('gender', 'female')->filter(fn ($p) => $p->schoolClass?->name === 'JSS1')->take(14) as $p) {
                Immunisation::create(['patient_id' => $p->id, 'vaccine_id' => $hpv->id, 'campaign_id' => $campaign->id, 'dose_number' => 1, 'given_on' => now()->subDays(40), 'batch_no' => 'HPV'.mt_rand(100, 999), 'site' => 'Left arm', 'given_by' => $nurse->id, 'given_by_name' => $nurse->name, 'source' => 'campaign', 'next_due_on' => now()->subDays(40)->addDays($hpv->interval_days)]);
            }
        }
    }

    // ------------------------------------------------------------------- extras
    protected function extras(Collection $patients): void
    {
        $nurse = $this->staff['nurse'];

        // incidents
        if (! Incident::query()->exists()) {
            foreach (range(1, 12) as $i) {
                $at = now()->subDays(mt_rand(1, 60))->setTime(mt_rand(8, 17), mt_rand(0, 59));
                Incident::create(['incident_no' => Sequence::next('incident_no', 'INC', 5, true), 'patient_id' => $patients->random()->id, 'occurred_at' => $at,
                    'type' => $this->pick(['sports_injury', 'sports_injury', 'fall', 'fight', 'burn']), 'location' => $this->pick(['Sports field', 'Sports field', 'Classroom block', 'Dormitory', 'Chemistry lab', 'Dining hall']),
                    'activity' => $this->pick(['Football', 'Athletics', 'Break time', 'Practical class', null]), 'severity' => $this->pick(['minor', 'minor', 'moderate', 'serious']),
                    'description' => 'Student was hurt during the activity and brought to the clinic.', 'witnesses' => 'Games master and two students', 'action_taken' => 'First aid given and parent informed.', 'reported_by' => $nurse->id]);
            }
        }
        // emergencies
        if (! Emergency::query()->exists()) {
            foreach ([['asthma_attack', 'Asthma attack during football'], ['seizure', 'Seizure in the dormitory'], ['fainting', 'Fainted at assembly'], ['fracture', 'Suspected wrist fracture, fall from a bench']] as $i => [$type, $event]) {
                Emergency::create(['emergency_no' => Sequence::next('emergency_no', 'EMG', 5, true), 'patient_id' => $patients->random()->id, 'occurred_at' => now()->subDays(mt_rand(3, 50)), 'event_type' => $type, 'event' => $event, 'location' => $this->pick(['Sports field', 'Dormitory', 'Assembly ground']),
                    'actions_taken' => 'Protocol followed. Student stabilised and parent called.', 'staff_present' => 'Nurse, games master', 'outcome' => 'Recovered. Reviewed by the doctor.', 'recorded_by' => $nurse->id]);
            }
        }
        // first-aid kits
        $kit = FirstAidKit::query()->first();
        if ($kit) {
            $kit->items()->where('name', 'like', 'Sterile gauze%')->update(['current_qty' => 2]);
            $kit->items()->where('name', 'Adhesive plasters')->update(['expires_on' => now()->addDays(25)]);
            $kit->update(['status' => 'needs_restock']);
        }
        // handovers
        if (! ShiftHandover::query()->exists()) {
            ShiftHandover::create(['shift' => 'day', 'handover_at' => now()->subHours(14), 'from_user_id' => $nurse->id, 'notes' => "Three students in the sick bay. Bed M-1 needs IV fluids reviewed at 06:00.\nStock of ACT is low: requisition raised.", 'pending_tasks' => 'Repeat malaria RDT at 06:00. Call the parent of the student in M-1.', 'acknowledged_by' => $this->staff['nurse']->id === $nurse->id ? $this->staff['doctor']->id : null, 'acknowledged_at' => now()->subHours(13)]);
            ShiftHandover::create(['shift' => 'night', 'handover_at' => now()->subHours(2), 'from_user_id' => $this->staff['doctor']->id, 'notes' => 'Quiet night. No new admissions. All observations on time.', 'pending_tasks' => null]);
        }
        // duty roster for this week
        foreach (range(0, 6) as $d) {
            $day = now()->startOfWeek()->addDays($d);
            if ($day->isSunday()) {
                continue;
            }
            DutyRoster::firstOrCreate(['user_id' => $this->staff['nurse']->id, 'duty_date' => $day->toDateString(), 'shift' => 'morning'], ['notes' => null]);
            DutyRoster::firstOrCreate(['user_id' => $this->staff[$d % 2 ? 'doctor' : 'nurse']->id, 'duty_date' => $day->toDateString(), 'shift' => 'afternoon'], ['notes' => null]);
        }
        // home medicines
        if (! HomeMedicine::query()->exists()) {
            foreach ($patients->random(2) as $p) {
                HomeMedicine::create(['patient_id' => $p->id, 'name' => $this->pick(['Carbamazepine', 'Salbutamol inhaler', 'Folic acid']), 'strength' => '200 mg', 'unit' => 'tablet', 'quantity_received' => 60, 'quantity_remaining' => 52, 'parent_instructions' => 'One tablet twice daily after food. Do not skip doses.', 'received_on' => now()->subDays(6), 'received_from' => 'Mother', 'expires_on' => now()->addMonths(9), 'storage_location' => 'Cabinet B', 'status' => 'in_use', 'received_by' => $nurse->id]);
            }
        }
        // requisition
        if (! Requisition::query()->exists()) {
            $req = Requisition::create(['requisition_no' => Sequence::next('requisition_no', 'REQ', 4, true), 'status' => 'submitted', 'requested_by' => $this->staff['pharmacist']->id, 'requested_on' => now()->subDays(2), 'needed_by' => now()->addDays(7), 'justification' => 'Malaria season: ACT and RDT kits below reorder level', 'estimated_total' => 0]);
            $total = 0;
            foreach (['Artemether/Lumefantrine', 'Malaria RDT kit', 'Oral rehydration salts'] as $g) {
                $i = Item::query()->where('generic_name', $g)->first();
                if ($i) {
                    $q = $i->reorder_level * 2;
                    $req->lines()->create(['item_id' => $i->id, 'description' => $i->full_label, 'quantity' => $q, 'unit_cost' => $i->unit_cost]);
                    $total += $q * $i->unit_cost;
                }
            }
            $req->update(['estimated_total' => $total]);
        }
    }
}
