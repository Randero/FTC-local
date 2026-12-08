<?php

namespace App\Support;

/** Fixed pick-lists (value => label) shared by forms, validation rules and displays. */
class Lists
{
    public static function sentBy(): array
    {
        return ['self' => 'Came by self', 'teacher' => 'Sent by teacher', 'house_master' => 'Sent by house master / matron', 'parent' => 'Brought by parent', 'other' => 'Other'];
    }

    public static function priorities(): array
    {
        return ['emergency' => 'Emergency', 'urgent' => 'Urgent', 'routine' => 'Routine'];
    }

    public static function visitStatuses(): array
    {
        return ['waiting' => 'Waiting', 'in_triage' => 'In triage', 'with_clinician' => 'With clinician', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    }

    public static function outcomes(): array
    {
        return [
            'returned_to_class' => 'Returned to class',
            'rest_in_hostel' => 'Rest in hostel',
            'admitted' => 'Admitted to sick bay',
            'sent_home' => 'Sent home',
            'referred' => 'Referred to hospital',
        ];
    }

    public static function genders(): array
    {
        return ['male' => 'Male', 'female' => 'Female'];
    }

    public static function residence(): array
    {
        return ['boarding' => 'Boarding', 'day' => 'Day'];
    }

    public static function patientTypes(): array
    {
        return ['student' => 'Student', 'staff' => 'Staff'];
    }

    public static function patientStatuses(): array
    {
        return ['active' => 'Active', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'transferred' => 'Transferred'];
    }

    public static function allergyTypes(): array
    {
        return ['drug' => 'Drug', 'food' => 'Food', 'other' => 'Other'];
    }

    public static function severities(): array
    {
        return ['mild' => 'Mild', 'moderate' => 'Moderate', 'severe' => 'Severe'];
    }

    public static function conditionCategories(): array
    {
        return ['asthma' => 'Asthma', 'sickle_cell' => 'Sickle cell disease', 'epilepsy' => 'Epilepsy', 'diabetes' => 'Diabetes', 'heart' => 'Heart condition', 'other' => 'Other'];
    }

    public static function consentTypes(): array
    {
        return ['treatment' => 'Consent for treatment', 'emergency' => 'Consent for emergency treatment', 'medication' => 'Consent for medication'];
    }

    public static function attachmentCategories(): array
    {
        return [
            'consent_form' => 'Signed consent form', 'entry_report' => 'Entry medical report', 'lab_result' => 'Lab result',
            'hospital_letter' => 'Hospital letter', 'immunisation_card' => 'Immunisation card', 'referral_report' => 'Referral report', 'other' => 'Other document',
        ];
    }

    public static function rapidTests(): array
    {
        return ['malaria_rdt' => 'Malaria RDT', 'pregnancy' => 'Pregnancy test', 'urinalysis' => 'Urinalysis', 'blood_glucose' => 'Blood glucose', 'other' => 'Other test'];
    }

    public static function testResults(): array
    {
        return ['negative' => 'Negative', 'positive' => 'Positive', 'invalid' => 'Invalid / repeat', 'value' => 'Value recorded'];
    }

    public static function treatmentTypes(): array
    {
        return ['first_aid' => 'First aid', 'dressing' => 'Wound dressing', 'injection' => 'Injection', 'nebulisation' => 'Nebulisation', 'observation' => 'Observation', 'other' => 'Other'];
    }

    public static function excuseTypes(): array
    {
        return ['class' => 'Excused from class', 'sports' => 'Excused from sports', 'prep' => 'Excused from prep', 'all_activities' => 'Excused from all activities'];
    }

    public static function incidentTypes(): array
    {
        return ['sports_injury' => 'Sports injury', 'fight' => 'Fight', 'fall' => 'Fall', 'burn' => 'Burn / scald', 'other' => 'Other'];
    }

    public static function contactMethods(): array
    {
        return ['phone_call' => 'Phone call', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'in_person' => 'In person', 'email' => 'Email'];
    }

    public static function itemTypes(): array
    {
        return ['drug' => 'Drug', 'consumable' => 'Consumable', 'equipment' => 'Equipment'];
    }

    public static function forms(): array
    {
        return collect(['tablet', 'capsule', 'syrup', 'suspension', 'injection', 'cream', 'ointment', 'drops', 'inhaler', 'sachet', 'lotion', 'suppository', 'solution', 'other'])
            ->mapWithKeys(fn ($f) => [$f => ucfirst($f)])->all();
    }

    public static function routes(): array
    {
        return collect(['oral', 'IM', 'IV', 'SC', 'topical', 'rectal', 'inhaled', 'eye', 'ear', 'nasal', 'sublingual'])->mapWithKeys(fn ($r) => [$r => $r])->all();
    }

    public static function movementTypes(): array
    {
        return ['received' => 'Received', 'dispensed' => 'Dispensed', 'transferred' => 'Transferred', 'damaged' => 'Damaged', 'expired' => 'Expired', 'returned' => 'Returned', 'adjusted' => 'Adjusted', 'stocktake' => 'Stock-take'];
    }

    public static function requisitionStatuses(): array
    {
        return ['draft' => 'Draft', 'submitted' => 'Awaiting approval', 'approved' => 'Approved', 'rejected' => 'Rejected', 'ordered' => 'Ordered', 'received' => 'Received', 'cancelled' => 'Cancelled'];
    }

    public static function medicationStatuses(): array
    {
        return ['given' => 'Given', 'missed' => 'Missed', 'refused' => 'Refused'];
    }

    public static function homeMedicineStatuses(): array
    {
        return ['stored' => 'Stored', 'in_use' => 'In use', 'returned' => 'Returned to parent', 'finished' => 'Finished', 'disposed' => 'Disposed'];
    }

    public static function dischargeOutcomes(): array
    {
        return ['returned_to_class' => 'Back to class', 'sent_home' => 'Sent home', 'referred' => 'Referred to hospital', 'other' => 'Other'];
    }

    public static function meals(): array
    {
        return ['none' => 'None', 'partial' => 'Partial', 'full' => 'Full'];
    }

    public static function hospitalTypes(): array
    {
        return ['hospital' => 'Hospital', 'clinic' => 'Clinic', 'specialist' => 'Specialist', 'laboratory' => 'Laboratory'];
    }

    public static function transports(): array
    {
        return ['school_vehicle' => 'School vehicle', 'ambulance' => 'Ambulance', 'parent' => 'Parent / guardian', 'taxi' => 'Taxi', 'other' => 'Other'];
    }

    public static function referralStatuses(): array
    {
        return ['pending' => 'Awaiting result', 'attended' => 'Seen at hospital', 'admitted' => 'Admitted', 'discharged' => 'Discharged', 'returned' => 'Back at school', 'closed' => 'Closed'];
    }

    public static function emergencyTypes(): array
    {
        return [
            'asthma_attack' => 'Asthma attack', 'sickle_cell_crisis' => 'Sickle cell crisis', 'seizure' => 'Seizure', 'anaphylaxis' => 'Anaphylaxis',
            'fracture' => 'Fracture', 'fainting' => 'Fainting', 'burn' => 'Burn', 'other' => 'Other emergency',
        ];
    }

    public static function kitStatuses(): array
    {
        return ['ok' => 'Complete', 'needs_restock' => 'Needs restocking', 'missing' => 'Missing / not found'];
    }

    public static function campaignStatuses(): array
    {
        return ['planned' => 'Planned', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    }

    public static function immunisationSources(): array
    {
        return ['clinic' => 'Given at clinic', 'campaign' => 'School campaign', 'home_card' => 'From card brought from home'];
    }

    public static function shifts(): array
    {
        return ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'night' => 'Night', 'full' => 'Full day'];
    }

    public static function wardGenders(): array
    {
        return ['male' => 'Male', 'female' => 'Female', 'mixed' => 'Mixed'];
    }

    public static function vitalParameters(): array
    {
        return [
            'temperature_c' => ['Temperature', '°C'], 'systolic' => ['Systolic BP', 'mmHg'], 'diastolic' => ['Diastolic BP', 'mmHg'],
            'pulse' => ['Pulse', 'bpm'], 'resp_rate' => ['Respiratory rate', '/min'], 'spo2' => ['SpO₂', '%'],
            'glucose_mgdl' => ['Blood glucose', 'mg/dL'], 'pain_score' => ['Pain score', '/10'],
        ];
    }

    public static function labCategories(): array
    {
        return collect(['Haematology', 'Parasitology', 'Clinical chemistry', 'Urinalysis', 'Serology and rapid tests', 'Microbiology', 'Other'])->mapWithKeys(fn ($c) => [$c => $c])->all();
    }

    public static function labResultTypes(): array
    {
        return ['numeric' => 'A number (with normal range)', 'choice' => 'One answer from a list (for example Positive or Negative)', 'text' => 'Free text'];
    }

    /** Badge colour (matches the <x-badge tone> names) for common status values. */
    public static function tone(string $value): string
    {
        return match ($value) {
            'emergency', 'severe', 'positive', 'missing', 'rejected', 'missed', 'expired', 'danger' => 'red',
            'urgent', 'moderate', 'needs_restock', 'submitted', 'waiting', 'pending', 'partial', 'refused', 'warning' => 'amber',
            'completed', 'dispensed', 'ok', 'approved', 'given', 'active', 'negative', 'discharged', 'returned', 'received', 'mild' => 'green',
            'with_clinician', 'in_triage', 'admitted', 'ongoing', 'ordered' => 'blue',
            default => 'slate',
        };
    }
}
