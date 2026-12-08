<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------- patients
        Schema::create('patients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('clinic_no', 30);
            $t->string('type', 20)->default('student'); // student | staff
            $t->string('admission_no', 40)->nullable();
            $t->string('staff_no', 40)->nullable();
            $t->string('first_name');
            $t->string('last_name');
            $t->string('other_names')->nullable();
            $t->string('photo_path')->nullable();
            $t->date('date_of_birth')->nullable();
            $t->string('gender', 10)->nullable(); // male | female
            $t->foreignId('school_class_id')->nullable()->constrained('school_classes');
            $t->foreignId('arm_id')->nullable()->constrained('arms');
            $t->foreignId('house_id')->nullable()->constrained('houses');
            $t->foreignId('hostel_id')->nullable()->constrained('hostels');
            $t->string('residence', 12)->default('day'); // boarding | day
            $t->foreignId('admission_session_id')->nullable()->constrained('academic_sessions');
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->string('blood_group', 5)->nullable();
            $t->string('genotype', 5)->nullable();
            $t->decimal('height_cm', 5, 1)->nullable();
            $t->decimal('weight_kg', 5, 1)->nullable();
            $t->text('disabilities')->nullable();
            $t->text('special_needs')->nullable();
            $t->boolean('has_alert')->default(false); // severe allergy or serious condition: drives the alert banner
            $t->string('status', 20)->default('active'); // active | graduated | withdrawn | transferred
            $t->timestamp('archived_at')->nullable();
            $t->string('archive_reason')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['school_id', 'clinic_no']);
            $t->index(['school_id', 'last_name', 'first_name']);
            $t->index(['school_id', 'admission_no']);
            $t->index(['school_id', 'status', 'school_class_id']);
        });

        Schema::create('patient_allergies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('type', 12)->default('drug'); // drug | food | other
            $t->string('allergen');
            $t->string('severity', 12)->default('mild'); // mild | moderate | severe
            $t->string('reaction')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('patient_conditions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('category', 20)->default('other'); // asthma sickle_cell epilepsy diabetes heart other
            $t->string('name');
            $t->boolean('is_serious')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('since_year')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('patient_medications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('drug_name');
            $t->string('dose')->nullable();
            $t->string('frequency')->nullable();
            $t->string('indication')->nullable();
            $t->date('started_on')->nullable();
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('relationship', 40)->nullable();
            $t->string('phone')->nullable();
            $t->string('alt_phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->boolean('is_preferred')->default(false);
            $t->boolean('is_emergency_contact')->default(true);
            $t->string('family_doctor')->nullable();
            $t->string('family_hospital')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('consents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // treatment | emergency | medication
            $t->boolean('is_granted')->default(true);
            $t->string('signed_by')->nullable();
            $t->date('signed_on')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->nullableMorphs('attachable');
            $t->unsignedBigInteger('patient_id')->nullable()->index();
            $t->string('category', 30)->default('other'); // consent_form entry_report lab_result hospital_letter immunisation_card referral_report other
            $t->string('title');
            $t->string('path', 500);
            $t->string('original_name')->nullable();
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->foreignId('uploaded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        // ------------------------------------------------------------ master lists
        Schema::create('diagnoses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('code', 12)->nullable(); // ICD-10
            $t->string('name');
            $t->string('category')->nullable();
            $t->boolean('is_common')->default(false); // quick pick
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['school_id', 'code']);
        });

        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // ------------------------------------------------------------------ visits
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('visit_no', 30);
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('academic_session_id')->nullable()->constrained('academic_sessions');
            $t->foreignId('term_id')->nullable()->constrained('terms');
            $t->timestamp('arrived_at');
            $t->string('sent_by', 20)->default('self'); // self teacher house_master parent other
            $t->string('sent_by_name')->nullable();
            $t->string('priority', 12)->default('routine'); // emergency | urgent | routine
            $t->string('status', 20)->default('waiting'); // waiting in_triage with_clinician completed cancelled
            $t->string('complaint');
            $t->text('complaint_details')->nullable();
            $t->string('restricted_category', 40)->nullable(); // counselling | reproductive_health
            $t->timestamp('called_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('attended_by')->nullable()->constrained('users');
            $t->string('outcome', 24)->nullable(); // returned_to_class rest_in_hostel admitted sent_home referred
            $t->text('outcome_notes')->nullable();
            $t->date('follow_up_date')->nullable();
            $t->string('follow_up_notes')->nullable();
            $t->timestamp('follow_up_done_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['school_id', 'visit_no']);
            $t->index(['school_id', 'arrived_at']);
            $t->index(['school_id', 'status']);
            $t->index(['patient_id', 'arrived_at']);
        });

        Schema::create('vitals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->unsignedBigInteger('visit_id')->nullable()->index();
            $t->unsignedBigInteger('sickbay_admission_id')->nullable()->index();
            $t->timestamp('recorded_at');
            $t->decimal('temperature_c', 4, 1)->nullable();
            $t->unsignedSmallInteger('systolic')->nullable();
            $t->unsignedSmallInteger('diastolic')->nullable();
            $t->unsignedSmallInteger('pulse')->nullable();
            $t->unsignedSmallInteger('resp_rate')->nullable();
            $t->unsignedSmallInteger('spo2')->nullable();
            $t->decimal('weight_kg', 5, 1)->nullable();
            $t->decimal('height_cm', 5, 1)->nullable();
            $t->decimal('glucose_mgdl', 5, 1)->nullable();
            $t->unsignedSmallInteger('pain_score')->nullable();
            $t->json('flags')->nullable(); // out-of-range warnings at the time of recording
            $t->string('notes')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['patient_id', 'recorded_at']);
        });

        // Clinical notes are append-only. A correction is a new row that points to the one it amends.
        Schema::create('clinical_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('visit_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->string('kind', 12)->default('nurse'); // nurse | doctor
            $t->text('history')->nullable();
            $t->text('examination')->nullable();
            $t->text('subjective')->nullable();
            $t->text('objective')->nullable();
            $t->text('assessment')->nullable();
            $t->text('plan')->nullable();
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('amends_note_id')->nullable()->constrained('clinical_notes');
            $t->string('amendment_reason')->nullable();
            $t->timestamp('superseded_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_comment')->nullable();
            $t->timestamps();
            $t->index(['visit_id']);
        });

        Schema::create('visit_diagnoses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('diagnosis_id')->constrained();
            $t->string('type', 12)->default('primary'); // primary | secondary
            $t->string('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('rapid_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('visit_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->string('test', 30); // malaria_rdt pregnancy urinalysis blood_glucose other
            $t->string('result', 20)->nullable(); // positive | negative | invalid | value
            $t->string('result_value')->nullable();
            $t->string('notes')->nullable();
            $t->foreignId('performed_by')->nullable()->constrained('users');
            $t->timestamp('performed_at');
            $t->timestamps();
        });

        Schema::create('treatments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('visit_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->string('type', 24)->default('other'); // dressing injection observation nebulisation first_aid other
            $t->string('description');
            $t->foreignId('given_by')->nullable()->constrained('users');
            $t->timestamp('given_at');
            $t->timestamps();
        });

        Schema::create('excuse_slips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('slip_no', 30);
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->string('type', 20)->default('class'); // class sports prep all_activities
            $t->date('from_date');
            $t->date('to_date');
            $t->string('reason')->nullable(); // kept general: teachers see this, not the diagnosis
            $t->foreignId('issued_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('incidents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('incident_no', 30);
            $t->foreignId('patient_id')->nullable()->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->timestamp('occurred_at');
            $t->string('type', 20)->default('other'); // sports_injury fight fall burn other
            $t->string('location');
            $t->string('activity')->nullable();
            $t->string('severity', 12)->default('minor'); // minor moderate serious
            $t->text('description');
            $t->text('witnesses')->nullable();
            $t->text('action_taken')->nullable();
            $t->foreignId('reported_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('parent_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('guardian_id')->nullable()->constrained();
            $t->string('method', 20)->default('phone_call'); // phone_call sms whatsapp in_person email
            $t->string('purpose')->nullable();
            $t->text('message')->nullable();
            $t->string('outcome')->nullable();
            $t->foreignId('contacted_by')->nullable()->constrained('users');
            $t->timestamp('contacted_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['parent_contacts', 'incidents', 'excuse_slips', 'treatments', 'rapid_tests', 'visit_diagnoses',
            'clinical_notes', 'vitals', 'visits', 'complaints', 'diagnoses', 'attachments', 'consents', 'guardians',
            'patient_medications', 'patient_conditions', 'patient_allergies', 'patients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
