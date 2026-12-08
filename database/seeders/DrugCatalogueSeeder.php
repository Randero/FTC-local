<?php

namespace Database\Seeders;

use App\Models\DosingTemplate;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

/**
 * A starter catalogue of drugs, consumables and equipment commonly held by a secondary-school clinic,
 * plus standard dosing templates. Review with the school doctor before use; edit in Pharmacy > Catalogue.
 */
class DrugCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        // [generic, brand, form, strength, unit, category, drug_class, strength_mg per unit, max single mg/kg, max daily mg/kg, reorder, cost]
        $drugs = [
            ['Paracetamol', 'Panadol', 'tablet', '500 mg', 'tablet', 'Analgesic / antipyretic', 'paracetamol', 500, 15, 60, 200, 5],
            ['Paracetamol', null, 'syrup', '120 mg/5 mL', 'ml', 'Analgesic / antipyretic', 'paracetamol', 24, 15, 60, 300, 2],
            ['Ibuprofen', 'Brufen', 'tablet', '400 mg', 'tablet', 'Analgesic / NSAID', 'nsaid', 400, 10, 40, 100, 8],
            ['Diclofenac', 'Voltaren', 'tablet', '50 mg', 'tablet', 'Analgesic / NSAID', 'nsaid', 50, 1.5, 3, 60, 10],
            ['Diclofenac', null, 'injection', '75 mg/3 mL', 'ampoule', 'Analgesic / NSAID', 'nsaid', 75, 1.5, 3, 10, 150],
            ['Artemether/Lumefantrine', 'Coartem', 'tablet', '20/120 mg', 'tablet', 'Antimalarial', 'artemisinin', null, null, null, 120, 60],
            ['Artesunate', null, 'injection', '60 mg', 'vial', 'Antimalarial', 'artemisinin', 60, 2.4, null, 10, 800],
            ['Artesunate/Amodiaquine', 'ASAQ', 'tablet', '100/270 mg', 'tablet', 'Antimalarial', 'artemisinin', null, null, null, 60, 80],
            ['Amoxicillin', 'Amoxil', 'capsule', '500 mg', 'capsule', 'Antibiotic', 'penicillin', 500, null, 90, 150, 25],
            ['Amoxicillin/Clavulanate', 'Augmentin', 'tablet', '625 mg', 'tablet', 'Antibiotic', 'penicillin', 500, null, 90, 60, 150],
            ['Ciprofloxacin', 'Ciprotab', 'tablet', '500 mg', 'tablet', 'Antibiotic', 'fluoroquinolone', 500, null, 30, 60, 30],
            ['Metronidazole', 'Flagyl', 'tablet', '400 mg', 'tablet', 'Antibiotic / antiprotozoal', 'nitroimidazole', 400, null, 30, 100, 8],
            ['Co-trimoxazole', 'Septrin', 'tablet', '480 mg', 'tablet', 'Antibiotic', 'sulfonamide', 480, null, null, 40, 10],
            ['Azithromycin', 'Zithromax', 'tablet', '500 mg', 'tablet', 'Antibiotic', 'macrolide', 500, null, 12, 30, 250],
            ['Erythromycin', null, 'tablet', '250 mg', 'tablet', 'Antibiotic', 'macrolide', 250, null, 50, 40, 20],
            ['Cefuroxime', 'Zinnat', 'tablet', '500 mg', 'tablet', 'Antibiotic', 'cephalosporin', 500, null, 30, 20, 400],
            ['Ceftriaxone', null, 'injection', '1 g', 'vial', 'Antibiotic', 'cephalosporin', 1000, null, 100, 10, 500],
            ['Gentamicin', null, 'injection', '80 mg/2 mL', 'ampoule', 'Antibiotic', 'aminoglycoside', 80, null, 7.5, 10, 100],
            ['Benzylpenicillin', null, 'injection', '1 MU', 'vial', 'Antibiotic', 'penicillin', null, null, null, 10, 200],
            ['Albendazole', 'Zentel', 'tablet', '400 mg', 'tablet', 'Antihelminthic', 'benzimidazole', 400, null, null, 40, 50],
            ['Oral rehydration salts', 'ORS', 'sachet', '20.5 g', 'sachet', 'Rehydration', null, null, null, null, 100, 40],
            ['Zinc sulphate', null, 'tablet', '20 mg', 'tablet', 'Rehydration', null, 20, null, null, 100, 10],
            ['Cetirizine', 'Zyrtec', 'tablet', '10 mg', 'tablet', 'Antihistamine', 'antihistamine', 10, null, null, 100, 8],
            ['Chlorpheniramine', 'Piriton', 'tablet', '4 mg', 'tablet', 'Antihistamine', 'antihistamine', 4, null, null, 100, 2],
            ['Loratadine', null, 'tablet', '10 mg', 'tablet', 'Antihistamine', 'antihistamine', 10, null, null, 50, 8],
            ['Promethazine', 'Phenergan', 'tablet', '25 mg', 'tablet', 'Antihistamine / antiemetic', 'phenothiazine', 25, null, null, 40, 6],
            ['Hydrocortisone', null, 'injection', '100 mg', 'vial', 'Corticosteroid', 'corticosteroid', 100, null, null, 10, 600],
            ['Dexamethasone', null, 'injection', '4 mg/mL', 'ampoule', 'Corticosteroid', 'corticosteroid', 4, null, null, 10, 150],
            ['Prednisolone', null, 'tablet', '5 mg', 'tablet', 'Corticosteroid', 'corticosteroid', 5, null, null, 60, 5],
            ['Adrenaline (epinephrine)', null, 'injection', '1 mg/mL', 'ampoule', 'Emergency', 'adrenaline', 1, null, null, 6, 700],
            ['Salbutamol', 'Ventolin', 'inhaler', '100 mcg/dose', 'inhaler', 'Respiratory', 'beta agonist', null, null, null, 6, 2500],
            ['Salbutamol', null, 'tablet', '4 mg', 'tablet', 'Respiratory', 'beta agonist', 4, null, null, 60, 3],
            ['Hyoscine butylbromide', 'Buscopan', 'tablet', '10 mg', 'tablet', 'Antispasmodic', 'antispasmodic', 10, null, null, 60, 20],
            ['Omeprazole', null, 'capsule', '20 mg', 'capsule', 'Antacid / PPI', 'ppi', 20, null, null, 60, 15],
            ['Aluminium/Magnesium hydroxide', 'Gelusil', 'suspension', '170 mL', 'ml', 'Antacid', null, null, null, null, 500, 2],
            ['Metoclopramide', 'Maxolon', 'tablet', '10 mg', 'tablet', 'Antiemetic', 'metoclopramide', 10, 0.5, 0.5, 40, 6],
            ['Bisacodyl', null, 'tablet', '5 mg', 'tablet', 'Laxative', null, 5, null, null, 30, 8],
            ['Folic acid', null, 'tablet', '5 mg', 'tablet', 'Vitamin / supplement', null, 5, null, null, 200, 3],
            ['Ferrous sulphate', null, 'tablet', '200 mg', 'tablet', 'Haematinic', 'iron', 200, null, null, 100, 3],
            ['Vitamin C', null, 'tablet', '100 mg', 'tablet', 'Vitamin / supplement', null, 100, null, null, 200, 2],
            ['Multivitamin', null, 'tablet', 'standard', 'tablet', 'Vitamin / supplement', null, null, null, null, 200, 5],
            ['Hydrocortisone', null, 'cream', '1%', 'tube', 'Dermatological', 'corticosteroid', null, null, null, 10, 600],
            ['Clotrimazole', 'Canesten', 'cream', '1%', 'tube', 'Dermatological / antifungal', 'azole', null, null, null, 10, 700],
            ['Calamine', null, 'lotion', '100 mL', 'bottle', 'Dermatological', null, null, null, null, 10, 600],
            ['Benzyl benzoate', null, 'lotion', '25%', 'bottle', 'Dermatological / scabicide', null, null, null, null, 10, 800],
            ['Silver sulfadiazine', 'Flamazine', 'cream', '1%', 'tube', 'Burns', 'sulfonamide', null, null, null, 6, 1500],
            ['Gentian violet', null, 'solution', '0.5%', 'bottle', 'Antiseptic', null, null, null, null, 6, 300],
            ['Povidone iodine', 'Betadine', 'solution', '10%', 'bottle', 'Antiseptic', 'iodine', null, null, null, 10, 900],
            ['Chloramphenicol', null, 'drops', '0.5% eye', 'bottle', 'Eye / ear', 'chloramphenicol', null, null, null, 8, 350],
            ['Tetracycline', null, 'ointment', '1% eye', 'tube', 'Eye / ear', 'tetracycline', null, null, null, 8, 250],
            ['Ciprofloxacin', null, 'drops', '0.3% ear/eye', 'bottle', 'Eye / ear', 'fluoroquinolone', null, null, null, 6, 900],
            ['Diazepam', null, 'injection', '10 mg/2 mL', 'ampoule', 'Emergency / anticonvulsant', 'benzodiazepine', 10, 0.3, null, 6, 300],
            ['Diazepam', null, 'solution', '5 mg rectal tube', 'tube', 'Emergency / anticonvulsant', 'benzodiazepine', 5, 0.5, null, 4, 700],
            ['Dextrose', null, 'injection', '50%', 'vial', 'Emergency', null, null, null, null, 4, 700],
            ['Tetanus toxoid', 'TT', 'injection', '0.5 mL', 'dose', 'Vaccine', null, null, null, null, 10, 500],
            ['Lidocaine', null, 'injection', '2%', 'vial', 'Anaesthetic', 'local anaesthetic', null, null, null, 4, 600],
        ];

        foreach ($drugs as [$generic, $brand, $form, $strength, $unit, $cat, $class, $mg, $single, $daily, $reorder, $cost]) {
            Item::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => 1, 'type' => 'drug', 'generic_name' => $generic, 'form' => $form, 'strength' => $strength],
                [
                    'brand_name' => $brand, 'unit' => $unit, 'category' => $cat, 'drug_class' => $class, 'strength_mg' => $mg,
                    'max_single_mg_per_kg' => $single, 'max_daily_mg_per_kg' => $daily, 'reorder_level' => $reorder, 'unit_cost' => $cost, 'track_expiry' => true,
                ]
            );
        }

        // Consumables: [name, unit, category, reorder, cost, track expiry]
        foreach ([
            ['Disposable gloves (box of 100)', 'box', 'Protective', 4, 3500, true], ['Cotton wool (400 g)', 'roll', 'Dressing', 6, 1500, false],
            ['Sterile gauze swabs (pack)', 'pack', 'Dressing', 20, 800, true], ['Crepe bandage 7.5 cm', 'roll', 'Dressing', 12, 700, false],
            ['Triangular bandage', 'piece', 'Dressing', 6, 600, false], ['Adhesive plaster (roll)', 'roll', 'Dressing', 10, 900, true],
            ['Plasters / bandaids (box)', 'box', 'Dressing', 6, 1200, true], ['Sterile dressing pack', 'pack', 'Dressing', 20, 1000, true],
            ['Suture pack', 'pack', 'Procedure', 6, 2500, true], ['Syringe 2 mL', 'piece', 'Injection', 100, 80, true], ['Syringe 5 mL', 'piece', 'Injection', 100, 90, true],
            ['Syringe 10 mL', 'piece', 'Injection', 50, 110, true], ['Needle 21G', 'piece', 'Injection', 100, 30, true], ['IV cannula 22G', 'piece', 'Injection', 20, 350, true],
            ['IV giving set', 'piece', 'Injection', 10, 500, true], ['Normal saline 0.9% (500 mL)', 'bag', 'IV fluid', 10, 900, true], ['Ringer\'s lactate (500 mL)', 'bag', 'IV fluid', 10, 950, true],
            ['Dextrose 5% (500 mL)', 'bag', 'IV fluid', 10, 900, true], ['Malaria RDT kit', 'test', 'Test kit', 100, 350, true], ['Pregnancy test strip', 'test', 'Test kit', 40, 150, true],
            ['Urinalysis strips (10 parameter)', 'strip', 'Test kit', 60, 200, true], ['Glucometer test strips', 'strip', 'Test kit', 100, 120, true], ['Lancets', 'piece', 'Test kit', 100, 15, true],
            ['Alcohol swabs', 'piece', 'Antiseptic', 200, 10, true], ['Face masks (box)', 'box', 'Protective', 4, 1500, true], ['Surgical spirit (500 mL)', 'bottle', 'Antiseptic', 6, 1200, true],
            ['Hydrogen peroxide (500 mL)', 'bottle', 'Antiseptic', 4, 900, true], ['Tongue depressors (box)', 'box', 'Examination', 2, 1500, false], ['Arm splint', 'piece', 'Orthopaedic', 4, 3500, false],
        ] as [$name, $unit, $cat, $reorder, $cost, $expiry]) {
            Item::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => 1, 'type' => 'consumable', 'generic_name' => $name],
                ['unit' => $unit, 'category' => $cat, 'reorder_level' => $reorder, 'unit_cost' => $cost, 'track_expiry' => $expiry]
            );
        }

        foreach ([
            'Digital thermometer', 'BP monitor (digital)', 'Pulse oximeter', 'Glucometer', 'Stethoscope', 'Nebuliser machine',
            'Weighing scale', 'Height measure (stadiometer)', 'Oxygen concentrator', 'Wheelchair', 'Stretcher',
        ] as $name) {
            Item::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => 1, 'type' => 'equipment', 'generic_name' => $name],
                ['unit' => 'piece', 'category' => 'Equipment', 'reorder_level' => 0, 'unit_cost' => 0, 'track_expiry' => false]
            );
        }

        foreach ([
            ['Sample Pharma Distributors', 'Sales desk', '0800 000 0001'],
            ['Sample Medical Supplies Ltd', 'Account manager', '0800 000 0002'],
        ] as [$name, $contact, $phone]) {
            Supplier::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'name' => $name], ['contact_person' => $contact, 'phone' => $phone]);
        }

        $this->dosingTemplates();
    }

    protected function dosingTemplates(): void
    {
        $find = fn (string $generic, ?string $form = null) => Item::withoutGlobalScopes()
            ->where('school_id', 1)->where('generic_name', $generic)->when($form, fn ($q) => $q->where('form', $form))->first();

        $coartem = $find('Artemether/Lumefantrine');
        $para = $find('Paracetamol', 'tablet');
        $amox = $find('Amoxicillin');
        $ibu = $find('Ibuprofen');
        $zinc = $find('Zinc sulphate');
        $ors = $find('Oral rehydration salts');
        $ceti = $find('Cetirizine');
        $metro = $find('Metronidazole');
        $cipro = $find('Ciprofloxacin', 'tablet');

        $rows = [];
        if ($coartem) {
            // Standard 6-dose, 3-day course by weight band (tablets per dose, twice daily)
            foreach ([[5, 14.9, 1], [15, 24.9, 2], [25, 34.9, 3], [35, 200, 4]] as [$min, $max, $tabs]) {
                $label = $max >= 200 ? '35 kg and above' : $min.'–'.(int) $max.' kg';
                $rows[] = ['Malaria ACT course: '.$label, 'Uncomplicated malaria', $coartem, $min, $max, $tabs, 'BD', 2, 'oral', 3, 'Take with food or milk. Complete all 6 doses.'];
            }
        }
        if ($para) {
            $rows[] = ['Paracetamol pain / fever: under 40 kg', 'Fever / pain', $para, 5, 39.9, 1, 'TDS', 3, 'oral', 3, 'Give when needed for fever or pain. Maximum 4 doses in 24 hours.'];
            $rows[] = ['Paracetamol pain / fever: 40 kg and above', 'Fever / pain', $para, 40, 200, 2, 'TDS', 3, 'oral', 3, 'Maximum 8 tablets in 24 hours.'];
        }
        if ($amox) {
            $rows[] = ['Amoxicillin 5-day course (40 kg and above)', 'Bacterial infection (URTI, tonsillitis)', $amox, 40, 200, 1, 'TDS', 3, 'oral', 5, 'Complete the full course.'];
        }
        if ($ibu) {
            $rows[] = ['Ibuprofen for period pain', 'Dysmenorrhoea', $ibu, 40, 200, 1, 'TDS', 3, 'oral', 3, 'Take after food. Avoid in asthma unless cleared by the doctor.'];
        }
        if ($ors) {
            $rows[] = ['ORS after each loose stool', 'Diarrhoea / dehydration', $ors, null, null, 1, 'PRN', 4, 'oral', 3, 'Dissolve one sachet in 1 litre of clean water. Sip often.'];
        }
        if ($zinc) {
            $rows[] = ['Zinc for diarrhoea', 'Diarrhoea', $zinc, null, null, 1, 'OD', 1, 'oral', 10, 'Give for the full 10 days.'];
        }
        if ($ceti) {
            $rows[] = ['Cetirizine for allergy', 'Allergic rhinitis / urticaria', $ceti, 30, 200, 1, 'OD', 1, 'oral', 5, 'May cause drowsiness.'];
        }
        if ($metro) {
            $rows[] = ['Metronidazole 5-day course (40 kg and above)', 'Amoebiasis / giardiasis', $metro, 40, 200, 1, 'TDS', 3, 'oral', 5, 'Take after food. Avoid alcohol.'];
        }
        if ($cipro) {
            $rows[] = ['Ciprofloxacin 7-day course (40 kg and above)', 'Typhoid fever (doctor to confirm)', $cipro, 40, 200, 1, 'BD', 2, 'oral', 7, 'Doctor review required.'];
        }

        foreach ($rows as [$name, $cond, $item, $min, $max, $qty, $freq, $perDay, $route, $days, $notes]) {
            DosingTemplate::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => 1, 'name' => $name],
                ['condition_name' => $cond, 'item_id' => $item->id, 'weight_min_kg' => $min, 'weight_max_kg' => $max, 'dose_qty' => $qty,
                    'frequency' => $freq, 'doses_per_day' => $perDay, 'route' => $route, 'duration_days' => $days, 'instructions' => $notes]
            );
        }
    }
}
