<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nik', 16)->unique()->nullable();
            $table->string('nisn', 10)->unique()->nullable();
            $table->string('birth_place');
            $table->date('birth_date');
            $table->enum('gender', ['L', 'P']);
            $table->string('religion', 30);
            $table->string('phone', 20);
            $table->text('address');
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('regency')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('applicant_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('school_name');
            $table->string('school_type', 30)->nullable();
            $table->year('graduation_year');
            $table->string('school_address')->nullable();
            $table->timestamps();
        });

        Schema::create('applicant_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('father_name');
            $table->string('father_nik', 16)->nullable();
            $table->enum('father_status', ['alive', 'deceased'])->default('alive');
            $table->string('father_education', 50)->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('mother_name');
            $table->string('mother_nik', 16)->nullable();
            $table->enum('mother_status', ['alive', 'deceased'])->default('alive');
            $table->string('mother_education', 50)->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relation', 50)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('guardian_occupation')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('registration_number', 30)->unique()->nullable();
            $table->foreignId('admission_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_wave_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admission_path_id')->constrained()->restrictOnDelete();
            $table->foreignId('study_program_choice_1_id')->constrained('study_programs')->restrictOnDelete();
            $table->foreignId('study_program_choice_2_id')->nullable()->constrained('study_programs')->nullOnDelete();
            $table->foreignId('accepted_study_program_id')->nullable()->constrained('study_programs')->nullOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revision_notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'admission_period_id'], 'applications_user_period_unique');
            $table->index(['admission_period_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
        Schema::dropIfExists('applicant_families');
        Schema::dropIfExists('applicant_educations');
        Schema::dropIfExists('applicant_profiles');
    }
};
