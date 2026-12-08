<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The test catalogue: what the laboratory can do, how its result is entered, and what counts as normal
        Schema::create('lab_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name', 150);
            $t->string('category', 60)->default('Other');
            $t->string('specimen', 60)->nullable();
            $t->string('result_type', 12)->default('text'); // numeric | choice | text
            $t->string('unit', 30)->nullable();
            $t->string('options', 300)->nullable();          // choice tests: comma-separated answers, e.g. Positive,Negative
            $t->decimal('ref_low', 10, 2)->nullable();
            $t->decimal('ref_high', 10, 2)->nullable();
            $t->string('ref_text', 100)->nullable();         // choice tests: the normal answer. Others: a printed reference note
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['school_id', 'name']);
        });

        Schema::create('lab_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('request_no', 30);
            $t->foreignId('patient_id')->constrained();
            $t->foreignId('visit_id')->nullable()->constrained();
            $t->foreignId('requested_by')->constrained('users');
            $t->string('priority', 10)->default('routine');   // routine | urgent
            $t->text('clinical_notes')->nullable();
            $t->string('status', 12)->default('requested');   // requested | collected | completed | cancelled
            $t->timestamp('requested_at')->useCurrent();
            $t->timestamp('collected_at')->nullable();
            $t->foreignId('collected_by')->nullable()->constrained('users');
            $t->timestamp('completed_at')->nullable();
            $t->string('cancelled_reason')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['school_id', 'request_no']);
            $t->index(['status', 'requested_at']);
        });

        Schema::create('lab_request_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lab_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lab_test_id')->constrained();
            $t->string('result_value', 500)->nullable();
            $t->decimal('result_numeric', 12, 3)->nullable();
            $t->string('flag', 10)->nullable();               // normal | low | high | abnormal
            $t->string('comment', 500)->nullable();
            $t->foreignId('resulted_by')->nullable()->constrained('users');
            $t->timestamp('resulted_at')->nullable();
            $t->timestamps();
            $t->unique(['lab_request_id', 'lab_test_id'], 'lab_items_request_test_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_request_items');
        Schema::dropIfExists('lab_requests');
        Schema::dropIfExists('lab_tests');
    }
};
