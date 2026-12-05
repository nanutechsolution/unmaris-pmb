<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A PMB draft must be creatable before the applicant has chosen an
     * admission path or study program. Previously both columns were
     * NOT NULL, which forced ApplicationService::draftFor() to pre-fill
     * them with the first active master record — so a brand-new account
     * appeared to have already chosen a program and a wave.
     *
     * Making the columns nullable is non-destructive: existing rows keep
     * their stored values. Submitted applications are still guaranteed to
     * have a path and a first choice by ApplicationService::submit().
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['admission_path_id']);
            $table->dropForeign(['study_program_choice_1_id']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedBigInteger('admission_path_id')->nullable()->change();
            $table->unsignedBigInteger('study_program_choice_1_id')->nullable()->change();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreign('admission_path_id')->references('id')->on('admission_paths')->restrictOnDelete();
            $table->foreign('study_program_choice_1_id')->references('id')->on('study_programs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['admission_path_id']);
            $table->dropForeign(['study_program_choice_1_id']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->unsignedBigInteger('admission_path_id')->nullable(false)->change();
            $table->unsignedBigInteger('study_program_choice_1_id')->nullable(false)->change();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreign('admission_path_id')->references('id')->on('admission_paths')->restrictOnDelete();
            $table->foreign('study_program_choice_1_id')->references('id')->on('study_programs')->restrictOnDelete();
        });
    }
};
