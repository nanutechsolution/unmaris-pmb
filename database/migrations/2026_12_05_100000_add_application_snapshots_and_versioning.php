<?php

use App\Services\SnapshotBackfillService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('nik', 16)->nullable();
            $table->string('nisn', 10)->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 1)->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('regency')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('application_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('school_name')->nullable();
            $table->string('school_type', 30)->nullable();
            $table->year('graduation_year')->nullable();
            $table->string('school_address')->nullable();
            $table->timestamps();
        });

        Schema::create('application_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('father_name')->nullable();
            $table->string('father_nik', 16)->nullable();
            $table->string('father_status', 20)->nullable();
            $table->string('father_education', 50)->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_nik', 16)->nullable();
            $table->string('mother_status', 20)->nullable();
            $table->string('mother_education', 50)->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relation', 50)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('guardian_occupation')->nullable();
            $table->timestamps();
        });

        Schema::create('application_data_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('section', 20);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();

            $table->index(['application_id', 'section']);
        });

        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->decimal('amount', 12, 2);
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->date('paid_at')->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payment_id', 'version_number'], 'payment_submissions_version_unique');
            $table->index(['application_id', 'submitted_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('active_submission_id')
                ->nullable()
                ->after('application_id')
                ->constrained('payment_submissions')
                ->nullOnDelete();
        });

        Schema::create('application_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_requirement_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size_kb')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['application_id', 'document_requirement_id', 'version_number'],
                'application_document_versions_unique',
            );
        });

        Schema::table('application_documents', function (Blueprint $table) {
            $table->foreignId('active_version_id')
                ->nullable()
                ->after('document_requirement_id')
                ->constrained('application_document_versions')
                ->nullOnDelete();
        });

        Schema::table('status_histories', function (Blueprint $table) {
            $table->foreignId('payment_submission_id')
                ->nullable()
                ->after('payment_id')
                ->constrained('payment_submissions')
                ->nullOnDelete();
            $table->foreignId('application_document_version_id')
                ->nullable()
                ->after('application_document_id')
                ->constrained('application_document_versions')
                ->nullOnDelete();
        });

        // Capture whatever data currently exists. This cannot restore history
        // that was never stored by the legacy schema.
        app(SnapshotBackfillService::class)->run();
    }

    public function down(): void
    {
        Schema::table('status_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_submission_id');
            $table->dropConstrainedForeignId('application_document_version_id');
        });

        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_version_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_submission_id');
        });

        Schema::dropIfExists('application_document_versions');
        Schema::dropIfExists('payment_submissions');
        Schema::dropIfExists('application_data_corrections');
        Schema::dropIfExists('application_families');
        Schema::dropIfExists('application_educations');
        Schema::dropIfExists('application_profiles');
    }
};
