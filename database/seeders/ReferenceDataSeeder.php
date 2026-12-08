<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\Complaint;
use App\Models\Diagnosis;
use App\Models\EmergencyProtocol;
use App\Models\FirstAidKit;
use App\Models\FirstAidKitItem;
use App\Models\Hospital;
use App\Models\LabTest;
use App\Models\NormalRange;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Database\Seeder;

/** Diagnoses (ICD-10), complaints, vaccines, hospitals, vital-sign ranges, emergency protocols, sick bay beds and first-aid kits. */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->diagnoses();
        $this->complaints();
        $this->vaccines();
        $this->labTests();
        $this->hospitals();
        $this->normalRanges();
        $this->protocols();
        $this->sickBay();
        $this->firstAidKits();
    }

    protected function diagnoses(): void
    {
        // [code, name, category, quick pick]
        $rows = [
            ['B50.9', 'Malaria (Plasmodium falciparum)', 'Infectious', 1], ['B54', 'Malaria, unspecified', 'Infectious', 0],
            ['A01.0', 'Typhoid fever', 'Infectious', 1], ['A09', 'Gastroenteritis (infectious diarrhoea)', 'Gastrointestinal', 1],
            ['J06.9', 'Upper respiratory tract infection (URTI)', 'Respiratory', 1], ['R51', 'Headache', 'Neurological', 1],
            ['N94.6', 'Dysmenorrhoea', 'Gynaecological', 1], ['T14.9', 'Injury, unspecified', 'Injury', 1],
            ['L08.9', 'Skin infection, local', 'Skin', 1], ['R50.9', 'Fever, unspecified', 'Symptoms', 1],
            ['R10.4', 'Abdominal pain', 'Gastrointestinal', 1], ['K29.7', 'Gastritis', 'Gastrointestinal', 1],
            ['J45.9', 'Asthma', 'Respiratory', 1], ['S61.9', 'Open wound of wrist / hand', 'Injury', 1],
            ['S93.4', 'Sprain of ankle', 'Injury', 1], ['H10.9', 'Conjunctivitis', 'Eye', 1],
            ['B86', 'Scabies', 'Skin', 0], ['B35.0', 'Tinea capitis (scalp ringworm)', 'Skin', 0], ['B35.4', 'Tinea corporis (ringworm)', 'Skin', 0],
            ['B35.3', 'Tinea pedis (athlete\'s foot)', 'Skin', 0], ['L01.0', 'Impetigo', 'Skin', 0], ['L02.9', 'Skin abscess / boil', 'Skin', 0],
            ['L20.9', 'Atopic dermatitis (eczema)', 'Skin', 0], ['L23.9', 'Allergic contact dermatitis', 'Skin', 0], ['L30.9', 'Dermatitis, unspecified', 'Skin', 0],
            ['L50.9', 'Urticaria (hives)', 'Skin', 0], ['L70.0', 'Acne vulgaris', 'Skin', 0], ['R21', 'Rash', 'Symptoms', 0],
            ['J00', 'Common cold (acute nasopharyngitis)', 'Respiratory', 0], ['J02.9', 'Acute pharyngitis', 'Respiratory', 0], ['J03.9', 'Acute tonsillitis', 'Respiratory', 0],
            ['J01.9', 'Acute sinusitis', 'Respiratory', 0], ['J20.9', 'Acute bronchitis', 'Respiratory', 0], ['J18.9', 'Pneumonia', 'Respiratory', 0],
            ['J30.4', 'Allergic rhinitis', 'Respiratory', 0], ['J11.1', 'Influenza', 'Respiratory', 0], ['R05', 'Cough', 'Symptoms', 0], ['R07.0', 'Sore throat', 'Symptoms', 0],
            ['R06.0', 'Dyspnoea (difficulty breathing)', 'Symptoms', 0], ['U07.1', 'COVID-19', 'Infectious', 0],
            ['H66.9', 'Otitis media', 'ENT', 0], ['H60.9', 'Otitis externa', 'ENT', 0], ['H92.0', 'Earache', 'ENT', 0], ['H00.0', 'Hordeolum (stye)', 'Eye', 0],
            ['B30.9', 'Viral conjunctivitis', 'Eye', 0], ['H52.7', 'Refractive error', 'Eye', 0], ['S05.9', 'Eye injury', 'Injury', 0],
            ['K30', 'Dyspepsia', 'Gastrointestinal', 0], ['K21.9', 'Gastro-oesophageal reflux disease', 'Gastrointestinal', 0], ['K59.0', 'Constipation', 'Gastrointestinal', 0],
            ['R11', 'Nausea and vomiting', 'Symptoms', 0], ['K52.9', 'Non-infective gastroenteritis', 'Gastrointestinal', 0], ['A06.9', 'Amoebiasis', 'Infectious', 0],
            ['B82.9', 'Intestinal parasitism (worms)', 'Infectious', 0], ['B77.9', 'Ascariasis', 'Infectious', 0], ['K02.9', 'Dental caries', 'Dental', 0],
            ['K08.8', 'Toothache', 'Dental', 0], ['K04.7', 'Dental abscess', 'Dental', 0],
            ['G43.9', 'Migraine', 'Neurological', 0], ['G40.9', 'Epilepsy', 'Neurological', 0], ['R55', 'Syncope (fainting)', 'Symptoms', 0], ['R42', 'Dizziness', 'Symptoms', 0],
            ['G03.9', 'Meningitis', 'Neurological', 0], ['R53', 'Malaise and fatigue', 'Symptoms', 0],
            ['N92.6', 'Irregular menstruation', 'Gynaecological', 0], ['N39.0', 'Urinary tract infection', 'Genitourinary', 0], ['N76.0', 'Acute vaginitis', 'Gynaecological', 0],
            ['Z32.1', 'Pregnancy confirmed', 'Reproductive', 0],
            ['D57.0', 'Sickle cell disease with crisis', 'Haematological', 0], ['D57.1', 'Sickle cell disease without crisis', 'Haematological', 0],
            ['D50.9', 'Iron deficiency anaemia', 'Haematological', 0], ['D64.9', 'Anaemia, unspecified', 'Haematological', 0],
            ['E10.9', 'Type 1 diabetes mellitus', 'Endocrine', 0], ['E11.9', 'Type 2 diabetes mellitus', 'Endocrine', 0], ['E16.2', 'Hypoglycaemia', 'Endocrine', 0],
            ['E66.9', 'Obesity', 'Endocrine', 0], ['E46', 'Malnutrition', 'Endocrine', 0], ['E86', 'Dehydration', 'Endocrine', 0],
            ['I10', 'Hypertension', 'Cardiovascular', 0], ['I51.9', 'Heart disease, unspecified', 'Cardiovascular', 0],
            ['F41.9', 'Anxiety disorder', 'Mental health', 0], ['F32.9', 'Depressive episode', 'Mental health', 0], ['F43.2', 'Adjustment disorder', 'Mental health', 0],
            ['F51.0', 'Insomnia', 'Mental health', 0], ['F90.9', 'Attention deficit hyperactivity disorder', 'Mental health', 0],
            ['M54.5', 'Low back pain', 'Musculoskeletal', 0], ['M79.1', 'Myalgia (muscle pain)', 'Musculoskeletal', 0], ['M25.5', 'Joint pain', 'Musculoskeletal', 0],
            ['S83.6', 'Sprain of knee', 'Injury', 0], ['S52.9', 'Fracture of forearm', 'Injury', 0], ['S62.9', 'Fracture of wrist / hand', 'Injury', 0],
            ['S82.9', 'Fracture of lower leg', 'Injury', 0], ['S00.9', 'Superficial head injury', 'Injury', 0], ['S09.9', 'Head injury, unspecified', 'Injury', 0],
            ['S91.3', 'Open wound of foot', 'Injury', 0], ['S01.9', 'Open wound of head', 'Injury', 0], ['T14.0', 'Superficial injury (bruise / abrasion)', 'Injury', 0],
            ['T30.0', 'Burn, unspecified', 'Injury', 0], ['T63.4', 'Insect bite / sting', 'Injury', 0], ['T78.2', 'Anaphylactic shock', 'Allergy', 0], ['T78.4', 'Allergy, unspecified', 'Allergy', 0],
            ['B01.9', 'Chickenpox', 'Infectious', 0], ['B05.9', 'Measles', 'Infectious', 0], ['B26.9', 'Mumps', 'Infectious', 0], ['B19.9', 'Viral hepatitis', 'Infectious', 0],
            ['B07', 'Viral warts', 'Skin', 0], ['A15.9', 'Tuberculosis (respiratory)', 'Infectious', 0],
            ['Z00.0', 'General medical examination', 'Other', 0], ['Z23', 'Immunisation encounter', 'Other', 0], ['Z02.7', 'Medical certificate issued', 'Other', 0],
            ['Z71.9', 'Counselling', 'Other', 0], ['Z76.0', 'Repeat medication', 'Other', 0],
        ];

        foreach ($rows as [$code, $name, $cat, $common]) {
            Diagnosis::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'code' => $code], ['name' => $name, 'category' => $cat, 'is_common' => (bool) $common]);
        }
    }

    protected function complaints(): void
    {
        foreach ([
            'Fever', 'Headache', 'Abdominal pain', 'Vomiting', 'Diarrhoea', 'Cough', 'Sore throat', 'Catarrh / runny nose', 'Body pains',
            'Toothache', 'Earache', 'Eye pain / redness', 'Skin rash / itching', 'Wound / cut', 'Sprain / twisted ankle', 'Menstrual cramps',
            'Weakness / tiredness', 'Dizziness', 'Fainting', 'Chest pain', 'Difficulty breathing', 'Asthma attack', 'Sports injury',
            'Insect bite / sting', 'Burn', 'Swelling', 'Nosebleed', 'Constipation', 'Painful urination', 'Anxiety / stress', 'Sleeplessness',
            'Review / follow-up', 'Routine medication', 'Medical certificate request',
        ] as $name) {
            Complaint::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'name' => $name]);
        }
    }

    protected function vaccines(): void
    {
        foreach ([
            ['Tetanus-diphtheria (Td)', 'Tetanus, diphtheria', 3, 180, true],
            ['Hepatitis B', 'Hepatitis B', 3, 30, true],
            ['HPV', 'Human papillomavirus', 2, 180, true],
            ['Meningitis (MenACWY / MenAfriVac)', 'Meningococcal meningitis', 1, null, true],
            ['Yellow fever', 'Yellow fever', 1, null, true],
            ['Typhoid conjugate', 'Typhoid fever', 1, null, false],
            ['Hepatitis A', 'Hepatitis A', 2, 180, false],
            ['COVID-19', 'COVID-19', 2, 28, false],
        ] as [$name, $disease, $doses, $interval, $routine]) {
            Vaccine::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'name' => $name], [
                'disease' => $disease, 'doses_required' => $doses, 'interval_days' => $interval, 'is_routine' => $routine,
            ]);
        }
    }

    /** The starting laboratory test list. Add, edit or turn off tests in Administration > Master lists > Laboratory tests. */
    protected function labTests(): void
    {
        $posNeg = 'Positive,Negative';
        $grade = 'Negative,Trace,+,++,+++';
        // [name, category, specimen, type, unit, low, high, options, normal answer / note]
        $rows = [
            ['Malaria rapid test (RDT)', 'Parasitology', 'Blood', 'choice', null, null, null, $posNeg, 'Negative'],
            ['Malaria parasite (microscopy)', 'Parasitology', 'Blood film', 'choice', null, null, null, 'Not seen,+,++,+++,++++', 'Not seen'],
            ['Stool microscopy', 'Parasitology', 'Stool', 'text', null, null, null, null, 'No ova or parasites seen'],
            ['Haemoglobin', 'Haematology', 'Blood', 'numeric', 'g/dL', 11.5, 15.5, null, null],
            ['Packed cell volume (PCV)', 'Haematology', 'Blood', 'numeric', '%', 34, 46, null, null],
            ['White blood cell count', 'Haematology', 'Blood', 'numeric', 'x10^9/L', 4.5, 13.5, null, null],
            ['ESR', 'Haematology', 'Blood', 'numeric', 'mm/hr', 0, 20, null, null],
            ['Blood group', 'Haematology', 'Blood', 'choice', null, null, null, 'A Rh+,A Rh-,B Rh+,B Rh-,AB Rh+,AB Rh-,O Rh+,O Rh-', null],
            ['Genotype', 'Haematology', 'Blood', 'choice', null, null, null, 'AA,AS,AC,SS,SC', null],
            ['Random blood glucose', 'Clinical chemistry', 'Blood', 'numeric', 'mg/dL', 70, 140, null, null],
            ['Fasting blood glucose', 'Clinical chemistry', 'Blood', 'numeric', 'mg/dL', 70, 100, null, null],
            ['Urine protein', 'Urinalysis', 'Urine', 'choice', null, null, null, $grade, 'Negative'],
            ['Urine glucose', 'Urinalysis', 'Urine', 'choice', null, null, null, $grade, 'Negative'],
            ['Urine ketones', 'Urinalysis', 'Urine', 'choice', null, null, null, $grade, 'Negative'],
            ['Urine blood', 'Urinalysis', 'Urine', 'choice', null, null, null, $grade, 'Negative'],
            ['Urine leucocytes', 'Urinalysis', 'Urine', 'choice', null, null, null, $grade, 'Negative'],
            ['Urine nitrite', 'Urinalysis', 'Urine', 'choice', null, null, null, $posNeg, 'Negative'],
            ['Urine pH', 'Urinalysis', 'Urine', 'numeric', null, 4.5, 8, null, null],
            ['Urine microscopy', 'Urinalysis', 'Urine', 'text', null, null, null, null, 'No significant findings'],
            ['Pregnancy test (urine)', 'Serology and rapid tests', 'Urine', 'choice', null, null, null, $posNeg, 'Negative'],
            ['Typhoid rapid test', 'Serology and rapid tests', 'Blood', 'choice', null, null, null, $posNeg, 'Negative'],
            ['Widal test', 'Serology and rapid tests', 'Blood', 'text', null, null, null, null, 'Titres below 1:80'],
            ['Hepatitis B surface antigen', 'Serology and rapid tests', 'Blood', 'choice', null, null, null, 'Reactive,Non-reactive', 'Non-reactive'],
            ['HIV screening (with consent and counselling)', 'Serology and rapid tests', 'Blood', 'choice', null, null, null, 'Reactive,Non-reactive', 'Non-reactive'],
            ['Throat swab culture', 'Microbiology', 'Swab', 'text', null, null, null, null, 'No pathogens isolated'],
            ['Wound swab culture', 'Microbiology', 'Swab', 'text', null, null, null, null, 'No pathogens isolated'],
            ['Skin scraping (fungal)', 'Microbiology', 'Skin scraping', 'choice', null, null, null, 'Fungal elements seen,No fungal elements seen', 'No fungal elements seen'],
            ['Other test (describe in the result)', 'Other', null, 'text', null, null, null, null, null],
        ];
        foreach ($rows as [$name, $category, $specimen, $type, $unit, $low, $high, $options, $normal]) {
            LabTest::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'name' => $name], [
                'category' => $category, 'specimen' => $specimen, 'result_type' => $type, 'unit' => $unit,
                'ref_low' => $low, 'ref_high' => $high, 'options' => $options, 'ref_text' => $normal,
            ]);
        }
    }

    protected function hospitals(): void
    {
        // Placeholders: replace with the real hospitals near the school (Master lists > Hospitals).
        foreach ([
            ['Sample General Hospital', 'hospital', 'Emergency, surgery, paediatrics, obstetrics', 5.0],
            ['Sample Teaching Hospital', 'hospital', 'All specialities, 24-hour emergency', 18.0],
            ['Sample Eye and ENT Clinic', 'specialist', 'Ophthalmology, ENT', 7.5],
            ['Sample Diagnostic Laboratory', 'laboratory', 'Blood tests, imaging', 3.0],
        ] as [$name, $type, $spec, $km]) {
            Hospital::withoutGlobalScopes()->firstOrCreate(['school_id' => 1, 'name' => $name], [
                'type' => $type, 'specialties' => $spec, 'distance_km' => $km, 'address' => 'Update this address', 'phone' => '0800 000 0000',
            ]);
        }
    }

    protected function normalRanges(): void
    {
        if (NormalRange::withoutGlobalScopes()->where('school_id', 1)->exists()) {
            return;
        }
        // parameter => [[age_min, age_max, min, max], ...]
        $table = [
            'temperature_c' => [[0, 120, 36.0, 37.5]],
            'pulse' => [[0, 12, 70, 110], [12, 18, 60, 100], [18, 120, 60, 100]],
            'resp_rate' => [[0, 12, 18, 25], [12, 18, 12, 20], [18, 120, 12, 20]],
            'systolic' => [[0, 12, 85, 115], [12, 18, 90, 125], [18, 120, 90, 130]],
            'diastolic' => [[0, 12, 50, 75], [12, 18, 55, 80], [18, 120, 60, 85]],
            'spo2' => [[0, 120, 95, 100]],
            'glucose_mgdl' => [[0, 120, 70, 140]],
            'pain_score' => [[0, 120, 0, 3]],
        ];
        foreach ($table as $param => $bands) {
            foreach ($bands as [$a, $b, $min, $max]) {
                NormalRange::withoutGlobalScopes()->create(['school_id' => 1, 'parameter' => $param, 'age_min' => $a, 'age_max' => $b, 'min_value' => $min, 'max_value' => $max]);
            }
        }
    }

    protected function protocols(): void
    {
        if (EmergencyProtocol::withoutGlobalScopes()->where('school_id', 1)->exists()) {
            return;
        }

        $protocols = [
            [
                'asthma', 'Asthma attack', 'wind', 'Struggling to breathe, wheezing, cannot finish sentences.',
                [
                    'Stay calm and keep the student sitting upright. Do not let them lie flat.',
                    'Give the reliever inhaler (salbutamol): one puff at a time through a spacer, 5 breaths per puff, up to 10 puffs.',
                    'Loosen tight clothing and move away from smoke, dust or the trigger.',
                    'Check SpO₂, pulse and breathing rate; repeat every 5 minutes.',
                    'If there is no improvement after 10 puffs, SpO₂ is below 92%, or lips look blue: call the ambulance, give oxygen and refer urgently.',
                    'Inform parents and the doctor. Record time, puffs given and response.',
                ],
                ['Cannot speak a full sentence', 'Lips or fingertips turning blue', 'Drawing in at the ribs or neck', 'Exhaustion or confusion'],
                ['Do not leave the student alone', 'Do not make them lie down', 'Do not give sedatives'],
            ],
            [
                'sickle-cell-crisis', 'Sickle cell crisis', 'droplets', 'Severe bone or joint pain, fever, pallor or jaundice in a student with sickle cell disease.',
                [
                    'Bring the student to the sick bay and keep them comfortably warm, never cold.',
                    'Encourage plenty of oral fluids unless vomiting.',
                    'Give pain relief as per the student\'s plan or doctor\'s order (paracetamol by weight; stronger pain relief by the doctor only).',
                    'Check temperature, pulse, SpO₂, and look for pallor, jaundice or a swollen abdomen.',
                    'Refer urgently for: fever of 38.5 °C or more, chest pain or breathing difficulty, severe headache, weakness of an arm or leg, slurred speech, severe belly pain, or marked pallor and drowsiness.',
                    'Inform parents. Record vitals and pain score every hour until stable.',
                ],
                ['Fever of 38.5 °C or more', 'Chest pain or fast breathing', 'Sudden weakness, headache or speech change', 'Very pale and drowsy'],
                ['Do not apply ice or cold packs', 'Do not delay referral when there is fever', 'Do not give aspirin'],
            ],
            [
                'seizure', 'Seizure (fit)', 'zap', 'Sudden jerking movements, loss of awareness.',
                [
                    'Note the time the seizure started.',
                    'Make the area safe and cushion the head. Loosen tight clothing around the neck.',
                    'Do not hold the student down and do not put anything in the mouth.',
                    'When the jerking stops, turn the student onto their side (recovery position).',
                    'Follow the student\'s own seizure plan if one exists (for example buccal midazolam given by a trained person).',
                    'Call the ambulance if the seizure lasts more than 5 minutes, repeats without recovery, is a first seizure, causes injury, or breathing is difficult.',
                    'After the seizure: check glucose, SpO₂ and pulse; let the student rest and stay with them. Inform parents and record the duration.',
                ],
                ['Seizure longer than 5 minutes', 'Second seizure without waking in between', 'Breathing problems afterwards', 'Injury to the head'],
                ['Do not restrain', 'Do not put anything in the mouth', 'Do not give food or drink until fully awake'],
            ],
            [
                'anaphylaxis', 'Anaphylaxis (severe allergic reaction)', 'siren', 'Swelling of lips or throat, wheeze, collapse, widespread rash after food, drug or sting.',
                [
                    'Call for help immediately and remove the trigger if possible.',
                    'Lay the student flat with legs raised. If breathing is difficult let them sit. Do not stand them up.',
                    'Give adrenaline (1 mg/mL) into the middle of the outer thigh: 0.5 mL if 12 years or older, 0.3 mL for 6 to 11 years. Repeat after 5 minutes if no improvement.',
                    'Call the ambulance and send to hospital even if the student seems to recover, because symptoms can return.',
                    'Give oxygen if available. Antihistamine and steroid are second-line only, after adrenaline.',
                    'Monitor breathing, pulse and blood pressure every 5 minutes. Record the time and dose of adrenaline.',
                ],
                ['Swollen lips, tongue or throat', 'Noisy breathing or wheeze', 'Faintness, pale and clammy', 'Rapid spreading rash with vomiting'],
                ['Do not wait to see if it settles', 'Do not give adrenaline late for fear of side effects', 'Do not let the student walk or stand'],
            ],
            [
                'fracture', 'Suspected fracture', 'bone', 'Pain, swelling, deformity or inability to use a limb after a fall or impact.',
                [
                    'Keep the student still. Do not move the injured part or try to straighten it.',
                    'If the skin is broken, control bleeding with a clean dressing and cover the wound.',
                    'Support the limb in the position found, splinting the joints above and below the injury.',
                    'Apply a cold pack wrapped in cloth for swelling. Never put ice directly on skin.',
                    'Check circulation beyond the injury: colour, warmth, pulse and feeling.',
                    'Give pain relief. Keep the student nil by mouth if surgery is likely.',
                    'If the head, neck or back may be injured, do not move the student and call the ambulance.',
                    'Refer for X-ray and inform parents.',
                ],
                ['Bone visible through the skin', 'Pale, cold or numb limb', 'Suspected neck or back injury', 'Heavy bleeding'],
                ['Do not try to realign the bone', 'Do not give food or drink if theatre is likely', 'Do not move a suspected spinal injury'],
            ],
            [
                'fainting', 'Fainting (syncope)', 'activity', 'Brief loss of consciousness with quick recovery.',
                [
                    'Lay the student flat and raise the legs about 30 cm.',
                    'Loosen collar and belt and give fresh air.',
                    'Check breathing and pulse. Check blood glucose.',
                    'When awake, let the student sit up slowly, then give a sweet drink if able to swallow.',
                    'Look for injury from the fall.',
                    'Refer urgently if not awake within 1 to 2 minutes, breathing is abnormal, there is chest pain, injury, or repeated fainting.',
                    'Inform parents if the episode was unexplained or repeated.',
                ],
                ['Not waking within 1–2 minutes', 'Chest pain or irregular pulse', 'Fainted during exercise', 'Injury to the head'],
                ['Do not sit the student up quickly', 'Do not give food or drink until fully awake', 'Do not slap the face'],
            ],
            [
                'burns', 'Burns and scalds', 'flame', 'Heat, hot liquid, chemical or electrical injury to the skin.',
                [
                    'Stop the burning process and move the student away from the source.',
                    'Cool the burn under cool running water for 20 minutes. Do not use ice.',
                    'Remove rings, watches and clothing unless stuck to the skin.',
                    'Cover loosely with clean cling film or a non-fluffy dressing.',
                    'Give pain relief and treat for shock if the burn is large.',
                    'Refer for: burns to face, hands, feet or genitals; larger than the student\'s palm; deep or blistering burns; chemical or electrical burns; breathing smoke.',
                    'Inform parents and record the cause, area and first aid given.',
                ],
                ['Burn larger than the student\'s palm', 'Face, hands, feet or genital burn', 'White, leathery or charred skin', 'Chemical, electrical or smoke inhalation'],
                ['Do not apply ice, butter, oil or toothpaste', 'Do not burst blisters', 'Do not remove clothing stuck to the burn'],
            ],
        ];

        foreach ($protocols as $i => [$slug, $title, $icon, $summary, $steps, $signs, $dont]) {
            EmergencyProtocol::withoutGlobalScopes()->create([
                'school_id' => 1, 'slug' => $slug, 'title' => $title, 'icon' => $icon, 'summary' => $summary,
                'steps' => $steps, 'warning_signs' => $signs, 'do_not' => $dont, 'sort_order' => $i,
            ]);
        }
    }

    protected function sickBay(): void
    {
        if (Ward::withoutGlobalScopes()->where('school_id', 1)->exists()) {
            return;
        }
        foreach ([['Male Ward', 'male', 'M'], ['Female Ward', 'female', 'F']] as [$name, $gender, $p]) {
            $ward = Ward::withoutGlobalScopes()->create(['school_id' => 1, 'name' => $name, 'gender' => $gender]);
            foreach (range(1, 6) as $n) {
                Bed::withoutGlobalScopes()->create(['school_id' => 1, 'ward_id' => $ward->id, 'label' => "$p-$n"]);
            }
        }
    }

    protected function firstAidKits(): void
    {
        if (FirstAidKit::withoutGlobalScopes()->where('school_id', 1)->exists()) {
            return;
        }
        $contents = [
            ['Adhesive plasters', 20], ['Sterile gauze swabs (pack)', 6], ['Crepe bandage 7.5 cm', 3], ['Triangular bandage', 2],
            ['Disposable gloves (pairs)', 6], ['Antiseptic solution', 1], ['Cotton wool', 1], ['Scissors', 1], ['Thermometer', 1], ['Paracetamol tablets (strip)', 2],
        ];
        foreach ([
            ['Sports field kit', 'Sports field pavilion', 'Games master'],
            ['Boys hostel kit', 'Boys Hostel A, housemaster\'s office', 'Housemaster'],
            ['Girls hostel kit', 'Girls Hostel A, matron\'s room', 'Matron'],
            ['Science laboratory kit', 'Chemistry laboratory', 'Lab technician'],
        ] as [$name, $loc, $custodian]) {
            $kit = FirstAidKit::withoutGlobalScopes()->create(['school_id' => 1, 'name' => $name, 'location' => $loc, 'custodian' => $custodian, 'last_checked_on' => today()->subDays(rand(5, 40))]);
            foreach ($contents as [$item, $qty]) {
                FirstAidKitItem::create(['first_aid_kit_id' => $kit->id, 'name' => $item, 'expected_qty' => $qty, 'current_qty' => $qty]);
            }
        }
    }
}
