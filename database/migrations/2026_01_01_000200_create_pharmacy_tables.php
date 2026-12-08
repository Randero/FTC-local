<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        // Drug catalogue + consumables + equipment in one table, told apart by `type`
        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('type', 12)->default('drug'); // drug | consumable | equipment
            $t->string('generic_name');
            $t->string('brand_name')->nullable();
            $t->string('form', 20)->nullable(); // tablet capsule syrup suspension injection cream ointment drops inhaler sachet other
            $t->string('strength', 60)->nullable(); // display text e.g. 500 mg
            $t->string('unit', 20)->default('piece'); // stock unit: tablet, ml, vial, piece, pack
            $t->string('category', 60)->nullable();
            $t->string('drug_class', 60)->nullable(); // used to match allergies (penicillin, sulfonamide, nsaid)
            $t->decimal('strength_mg', 10, 3)->nullable(); // mg of active ingredient per stock unit (for dose-safety checks)
            $t->decimal('max_single_mg_per_kg', 8, 2)->nullable();
            $t->decimal('max_daily_mg_per_kg', 8, 2)->nullable();
            $t->decimal('reorder_level', 12, 2)->default(0);
            $t->boolean('track_expiry')->default(true);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->string('shelf_location')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['school_id', 'type', 'generic_name']);
        });

        Schema::create('stock_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('receipt_no', 30);
            $t->foreignId('supplier_id')->nullable()->constrained();
            $t->string('invoice_no')->nullable();
            $t->date('received_on');
            $t->decimal('total_cost', 14, 2)->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('stock_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('stock_receipt_id')->nullable()->constrained();
            $t->foreignId('supplier_id')->nullable()->constrained();
            $t->string('batch_no', 60);
            $t->date('manufactured_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->decimal('quantity_received', 12, 2);
            $t->decimal('quantity_remaining', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->boolean('is_quarantined')->default(false);
            $t->timestamps();
            $t->index(['item_id', 'expires_on']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('batch_id')->nullable()->constrained('stock_batches');
            $t->string('type', 16); // received dispensed transferred damaged expired returned adjusted stocktake
            $t->decimal('quantity', 12, 2); // signed: + in, - out
            $t->decimal('balance_after', 12, 2)->nullable(); // item balance after this movement
            $t->string('reason')->nullable();
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['item_id', 'created_at']);
            $t->index(['school_id', 'type', 'created_at']);
        });

        Schema::create('stocktakes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('reference', 30);
            $t->string('title');
            $t->date('counted_on');
            $t->string('status', 12)->default('draft'); // draft | finalised
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->foreignId('finalised_by')->nullable()->constrained('users');
            $t->timestamp('finalised_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stocktake_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stocktake_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('batch_id')->nullable()->constrained('stock_batches');
            $t->decimal('system_qty', 12, 2);
            $t->decimal('counted_qty', 12, 2)->nullable();
            $t->decimal('variance', 12, 2)->nullable();
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->string('note')->nullable();
        });

        Schema::create('requisitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('requisition_no', 30);
            $t->string('status', 12)->default('draft'); // draft submitted approved rejected ordered received cancelled
            $t->foreignId('requested_by')->nullable()->constrained('users');
            $t->date('requested_on');
            $t->date('needed_by')->nullable();
            $t->text('justification')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->decimal('estimated_total', 14, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('requisition_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->nullable()->constrained();
            $t->string('description');
            $t->decimal('quantity', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
        });

        Schema::create('dosing_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('condition_name')->nullable();
            $t->foreignId('item_id')->constrained();
            $t->decimal('weight_min_kg', 5, 1)->nullable();
            $t->decimal('weight_max_kg', 5, 1)->nullable();
            $t->decimal('dose_qty', 8, 2); // stock units per dose
            $t->string('frequency', 12)->default('BD'); // OD BD TDS QDS NOCTE PRN STAT
            $t->unsignedTinyInteger('doses_per_day')->default(2);
            $t->string('route', 20)->default('oral');
            $t->unsignedSmallInteger('duration_days')->default(3);
            $t->string('instructions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('rx_no', 30);
            $t->foreignId('visit_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('prescribed_by')->constrained('users');
            $t->string('status', 12)->default('pending'); // pending partial dispensed cancelled
            $t->text('notes')->nullable();
            $t->decimal('weight_kg', 5, 1)->nullable();
            $t->text('allergy_override_reason')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['school_id', 'status']);
        });

        Schema::create('prescription_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->decimal('dose_qty', 8, 2); // stock units per dose
            $t->string('frequency', 12)->default('BD');
            $t->unsignedTinyInteger('doses_per_day')->default(2);
            $t->string('route', 20)->default('oral');
            $t->unsignedSmallInteger('duration_days')->default(3);
            $t->decimal('quantity', 12, 2);
            $t->decimal('quantity_dispensed', 12, 2)->default(0);
            $t->string('instructions')->nullable();
            $t->json('warnings')->nullable();
            $t->string('status', 12)->default('pending'); // pending partial dispensed cancelled
            $t->timestamps();
        });

        Schema::create('dispensings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('prescription_item_id')->nullable()->constrained('prescription_items');
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('batch_id')->constrained('stock_batches');
            $t->decimal('quantity', 12, 2);
            $t->foreignId('dispensed_by')->constrained('users');
            $t->timestamp('dispensed_at');
            $t->timestamps();
            $t->index(['item_id', 'dispensed_at']);
        });

        // Supervised medication for boarders and sick-bay patients
        Schema::create('medication_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->unsignedBigInteger('visit_id')->nullable();
            $t->unsignedBigInteger('sickbay_admission_id')->nullable()->index();
            $t->unsignedBigInteger('prescription_item_id')->nullable();
            $t->foreignId('item_id')->nullable()->constrained();
            $t->string('drug_name');
            $t->string('dose');
            $t->string('route', 20)->default('oral');
            $t->json('times'); // ["08:00","20:00"]
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('source', 12)->default('clinic'); // clinic | home
            $t->string('instructions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('medication_administrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('medication_schedule_id')->constrained()->cascadeOnDelete();
            $t->foreignId('patient_id')->constrained();
            $t->timestamp('scheduled_at');
            $t->string('status', 10)->default('pending'); // pending given missed refused
            $t->timestamp('administered_at')->nullable();
            $t->foreignId('administered_by')->nullable()->constrained('users');
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['medication_schedule_id', 'scheduled_at'], 'med_admin_schedule_time_unique');
            $t->index(['school_id', 'scheduled_at', 'status'], 'med_admin_due_index');
        });

        Schema::create('home_medicines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('patient_id')->constrained();
            $t->string('name');
            $t->string('strength')->nullable();
            $t->string('unit', 20)->default('tablet');
            $t->decimal('quantity_received', 10, 2)->default(0);
            $t->decimal('quantity_remaining', 10, 2)->default(0);
            $t->text('parent_instructions')->nullable();
            $t->date('received_on');
            $t->string('received_from')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('storage_location')->nullable();
            $t->string('status', 12)->default('stored'); // stored in_use returned finished disposed
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['home_medicines', 'medication_administrations', 'medication_schedules', 'dispensings', 'prescription_items',
            'prescriptions', 'dosing_templates', 'requisition_lines', 'requisitions', 'stocktake_lines', 'stocktakes',
            'stock_movements', 'stock_batches', 'stock_receipts', 'items', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
