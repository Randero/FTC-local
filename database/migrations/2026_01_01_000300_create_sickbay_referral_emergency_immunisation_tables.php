<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --------------------------------------------------------------- sick bay
        Schema::create('wards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('gender', 10)->default('mixed'); // male | female | mixed
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('beds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('ward_id')->constrained();
            $t->string('label');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('sickbay_admissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('admission_no', 30);
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('bed_id')->nullable()->constrained();
            $t->timestamp('admitted_at');
            $t->text('reason');
            $t->foreignId('admitted_by')->nullable()->constrained('users');
            $t->string('status', 12)->default('admitted'); // admitted | discharged
            $t->unsignedSmallInteger('obs_interval_minutes')->default(240);
            $t->timestamp('discharged_at')->nullable();
            $t->text('discharge_summary')->nullable();
            $t->string('discharge_outcome', 24)->nullable(); // returned_to_class sent_home referred other
            $t->foreignId('discharged_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['school_id', 'status']);
        });

        Schema::create('sickbay_observations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sickbay_admission_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('vital_id')->nullable();
            $t->timestamp('observed_at');
            $t->string('meal', 12)->nullable(); // none partial full
            $t->unsignedSmallInteger('fluid_intake_ml')->nullable();
            $t->unsignedSmallInteger('urine_output_ml')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('shift_handovers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('shift', 10)->default('day'); // day | night
            $t->timestamp('handover_at');
            $t->text('notes');
            $t->text('pending_tasks')->nullable();
            $t->foreignId('from_user_id')->constrained('users');
            $t->foreignId('acknowledged_by')->nullable()->constrained('users');
            $t->timestamp('acknowledged_at')->nullable();
            $t->timestamps();
        });

        // -------------------------------------------------------------- referrals
        Schema::create('hospitals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('type', 16)->default('hospital'); // hospital clinic specialist laboratory
            $t->string('specialties')->nullable();
            $t->text('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('alt_phone')->nullable();
            $t->string('email')->nullable();
            $t->string('contact_person')->nullable();
            $t->decimal('distance_km', 6, 1)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('referral_no', 30);
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('hospital_id')->constrained();
            $t->string('urgency', 12)->default('urgent'); // routine urgent emergency
            $t->text('reason');
            $t->text('findings')->nullable();
            $t->text('treatment_given')->nullable();
            $t->foreignId('referred_by')->nullable()->constrained('users');
            $t->timestamp('referred_at');
            $t->string('transport', 20)->nullable(); // school_vehicle ambulance parent taxi other
            $t->foreignId('escort_user_id')->nullable()->constrained('users');
            $t->string('escort_name')->nullable();
            $t->timestamp('departed_at')->nullable();
            $t->boolean('parent_notified')->default(false);
            $t->timestamp('parent_notified_at')->nullable();
            $t->string('parent_notified_how')->nullable();
            $t->foreignId('parent_notified_by')->nullable()->constrained('users');
            $t->string('status', 12)->default('pending'); // pending attended admitted discharged returned closed
            $t->text('hospital_diagnosis')->nullable();
            $t->text('hospital_treatment')->nullable();
            $t->date('admitted_on')->nullable();
            $t->date('discharged_on')->nullable();
            $t->date('returned_on')->nullable();
            $t->text('follow_up_instructions')->nullable();
            $t->foreignId('result_recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        // ------------------------------------------------------------ emergencies
        Schema::create('emergency_protocols', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('slug', 40);
            $t->string('title');
            $t->string('icon', 30)->nullable();
            $t->string('summary', 500)->nullable();
            $t->json('steps');
            $t->json('warning_signs')->nullable();
            $t->json('do_not')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('emergencies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('emergency_no', 30);
            $t->foreignId('patient_id')->nullable()->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->timestamp('occurred_at');
            $t->string('event_type', 24)->default('other'); // asthma_attack sickle_cell_crisis seizure anaphylaxis fracture fainting burn other
            $t->string('event');
            $t->string('location')->nullable();
            $t->text('actions_taken')->nullable();
            $t->text('staff_present')->nullable();
            $t->text('outcome')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('first_aid_kits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('location');
            $t->string('custodian')->nullable();
            $t->date('last_checked_on')->nullable();
            $t->string('status', 16)->default('ok'); // ok needs_restock missing
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('first_aid_kit_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('first_aid_kit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->nullable()->constrained();
            $t->string('name');
            $t->unsignedSmallInteger('expected_qty')->default(1);
            $t->unsignedSmallInteger('current_qty')->default(0);
            $t->date('expires_on')->nullable();
        });

        Schema::create('first_aid_restocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('first_aid_kit_id')->constrained()->cascadeOnDelete();
            $t->date('restocked_on');
            $t->text('notes')->nullable();
            $t->foreignId('restocked_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        // ---------------------------------------------------------- immunisations
        Schema::create('vaccines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('disease')->nullable();
            $t->unsignedTinyInteger('doses_required')->default(1);
            $t->unsignedSmallInteger('interval_days')->nullable(); // between doses
            $t->boolean('is_routine')->default(true); // included in coverage + due lists
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('vaccination_campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->foreignId('vaccine_id')->constrained();
            $t->date('campaign_date');
            $t->string('target_group')->nullable();
            $t->string('status', 12)->default('planned'); // planned ongoing completed cancelled
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('immunisations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('vaccine_id')->constrained();
            $t->foreignId('campaign_id')->nullable()->constrained('vaccination_campaigns');
            $t->unsignedTinyInteger('dose_number')->default(1);
            $t->date('given_on');
            $t->string('batch_no', 60)->nullable();
            $t->string('site', 30)->nullable();
            $t->foreignId('given_by')->nullable()->constrained('users');
            $t->string('given_by_name')->nullable();
            $t->string('source', 12)->default('clinic'); // clinic campaign home_card
            $t->date('next_due_on')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['patient_id', 'vaccine_id']);
        });
    }

    public function down(): void
    {
        foreach (['immunisations', 'vaccination_campaigns', 'vaccines', 'first_aid_restocks', 'first_aid_kit_items',
            'first_aid_kits', 'emergencies', 'emergency_protocols', 'referrals', 'hospitals', 'shift_handovers',
            'sickbay_observations', 'sickbay_admissions', 'beds', 'wards'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
