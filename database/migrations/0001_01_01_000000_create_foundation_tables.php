<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foundation: school profile, roles and permissions, staff accounts, settings,
 * audit trail, academic structure, backups, duty roster, vital-sign ranges.
 *
 * Portable by design: no enum columns, no MySQL-only features. Every main table
 * carries school_id so the system can later serve several schools (e.g. on Supabase / PostgreSQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('short_name')->nullable();
            $t->string('motto')->nullable();
            $t->text('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('website')->nullable();
            $t->string('logo_path')->nullable();
            $t->string('principal_name')->nullable();
            $t->text('letterhead_note')->nullable();
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('slug');
            $t->string('description')->nullable();
            $t->boolean('is_system')->default(false);
            $t->timestamps();
            $t->unique(['school_id', 'slug']);
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('group');
            $t->string('label');
            $t->string('description')->nullable();
        });

        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'permission_id']);
        });

        // Academic structure -------------------------------------------------
        Schema::create('academic_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name'); // 2026/2027
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->boolean('is_current')->default(false);
            $t->timestamps();
        });

        Schema::create('terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('academic_session_id')->constrained('academic_sessions');
            $t->string('name'); // First Term
            $t->date('starts_on');
            $t->date('ends_on');
            $t->boolean('is_current')->default(false);
            $t->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name'); // JSS1
            $t->unsignedSmallInteger('level')->default(1);
            $t->unsignedBigInteger('next_class_id')->nullable(); // promotion target; null + is_final = graduates
            $t->boolean('is_final')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('arms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('houses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('colour')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('hostels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->string('gender')->default('mixed'); // male | female | mixed
            $t->unsignedSmallInteger('capacity')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Staff accounts -----------------------------------------------------
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('role_id')->nullable()->constrained('roles');
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('job_title')->nullable();
            $t->string('password');
            $t->string('status')->default('active'); // active | suspended
            $t->boolean('must_change_password')->default(false);
            $t->timestamp('password_changed_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->unsignedSmallInteger('failed_login_attempts')->default(0);
            $t->timestamp('locked_until')->nullable();
            // teachers / house masters only see their own students
            $t->foreignId('assigned_class_id')->nullable()->constrained('school_classes');
            $t->foreignId('assigned_house_id')->nullable()->constrained('houses');
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        // Restricted categories (counselling, sexual & reproductive health): named staff only
        Schema::create('user_restricted_access', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('category');
            $t->primary(['user_id', 'category']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        // Settings, numbering, audit ----------------------------------------
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('key');
            $t->text('value')->nullable();
            $t->timestamps();
            $t->unique(['school_id', 'key']);
        });

        Schema::create('sequences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('name');
            $t->unsignedBigInteger('value')->default(0);
            $t->unique(['school_id', 'name']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('user_name')->nullable();
            $t->string('event', 40)->index(); // view create update delete restore print export login logout login_failed backup restore
            $t->string('auditable_type')->nullable();
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->unsignedBigInteger('patient_id')->nullable()->index();
            $t->string('description', 500)->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('computer')->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->string('url', 500)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id')->nullable();
            $t->string('filename');
            $t->string('path', 500);
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('type')->default('manual'); // auto | manual | pre_restore
            $t->string('status')->default('success'); // success | failed
            $t->text('note')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('duty_rosters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->date('duty_date');
            $t->string('shift')->default('full'); // morning | afternoon | night | full
            $t->string('notes')->nullable();
            $t->timestamps();
            $t->index(['school_id', 'duty_date']);
        });

        // Vital-sign normal ranges by age group
        Schema::create('normal_ranges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('parameter'); // temperature_c systolic diastolic pulse resp_rate spo2 glucose_mgdl pain_score
            $t->decimal('age_min', 5, 1)->default(0);
            $t->decimal('age_max', 5, 1)->default(120);
            $t->decimal('min_value', 7, 1)->nullable();
            $t->decimal('max_value', 7, 1)->nullable();
            $t->timestamps();
            $t->index(['school_id', 'parameter']);
        });
    }

    public function down(): void
    {
        foreach (['normal_ranges', 'duty_rosters', 'backups', 'audit_logs', 'sequences', 'settings', 'sessions',
            'password_reset_tokens', 'user_restricted_access', 'users', 'hostels', 'houses', 'arms', 'school_classes',
            'terms', 'academic_sessions', 'permission_role', 'permissions', 'roles', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
