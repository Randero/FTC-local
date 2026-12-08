<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for every official document the system prints. The QR code on the paper points at it, so anyone can
        // check that a letter, report or slip really came from this clinic. It stores no clinical details, only who, what and when.
        Schema::create('document_verifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('code', 16)->unique();
            $t->string('doc_type', 80);
            $t->string('doc_ref', 60)->nullable();
            $t->string('title', 160);
            $t->string('subject', 120)->nullable();      // masked: initials and class only
            $t->string('summary', 255)->nullable();
            $t->string('fingerprint', 64);
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('issued_by_name', 150)->nullable();
            $t->string('issued_by_role', 100)->nullable();
            $t->timestamp('issued_at')->useCurrent();
            $t->timestamp('revoked_at')->nullable();
            $t->string('revoked_reason', 200)->nullable();
            $t->unsignedInteger('checks')->default(0);
            $t->timestamp('last_checked_at')->nullable();
            $t->timestamps();
            $t->index(['doc_type', 'doc_ref']);
            $t->index('fingerprint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_verifications');
    }
};
