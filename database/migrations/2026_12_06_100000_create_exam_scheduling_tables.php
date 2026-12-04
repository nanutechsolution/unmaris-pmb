<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Selection flow configuration. A row with a NULL admission_path_id is
         * the default for the whole period. MySQL treats NULLs as distinct in
         * unique indexes, so a stored generated key (COALESCE(path_id, 0)) is
         * used to guarantee exactly one default row per period.
         */
        Schema::create('admission_selection_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->cascadeOnDelete();
            // MySQL forbids CASCADE/SET NULL on a base column referenced by a
            // stored generated column, so the path is protected from deletion.
            $table->foreignId('admission_path_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('admission_path_key')->storedAs('COALESCE(admission_path_id, 0)');
            $table->string('selection_flow', 30)->default('written_then_interview');
            $table->boolean('written_pass_enabled')->default(false);
            $table->decimal('written_pass_score', 5, 2)->nullable();
            $table->decimal('written_weight', 5, 2)->nullable();
            $table->decimal('interview_weight', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_period_id', 'admission_path_key'],
                'admission_selection_settings_period_path_unique',
            );
        });

        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_wave_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('admission_path_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('exam_type', 20)->index();
            $table->string('title');
            $table->date('exam_date');
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['admission_period_id', 'exam_type', 'exam_date'], 'exam_schedules_period_type_date_index');
            $table->index('admission_wave_id');
            $table->index('admission_path_id');
        });

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location');
            $table->string('building')->nullable();
            $table->string('room')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->index(['exam_schedule_id', 'sort_order'], 'exam_sessions_schedule_sort_index');
        });

        Schema::create('exam_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('application_id')->constrained()->restrictOnDelete();
            $table->string('exam_type', 20)->index();
            $table->string('status', 20)->default('scheduled')->index();
            $table->decimal('score', 5, 2)->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('replaced_by_id')->nullable()->constrained('exam_participants')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            // A participant may have only one active placement per exam type.
            // Historical rows (rescheduled/absent/cancelled) become NULL and
            // therefore do not collide, while MySQL still allows many NULLs.
            $table->string('active_key', 100)->nullable()->storedAs(
                "CASE WHEN status IN ('scheduled','attended') THEN CONCAT(application_id, '-', exam_type) ELSE NULL END",
            );
            $table->unique('active_key', 'exam_participants_active_unique');
            $table->index(['exam_session_id', 'application_id'], 'exam_participants_session_application_index');
            $table->index(['application_id', 'exam_type'], 'exam_participants_application_type_index');
        });

        Schema::create('exam_participant_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_participant_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['exam_participant_id', 'created_at'], 'exam_participant_histories_participant_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_participant_histories');
        Schema::dropIfExists('exam_participants');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('admission_selection_settings');
    }
};
