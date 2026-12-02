<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive migration: links each applicant registration to a PMB admission period.
     *
     * Nullable on purpose:
     * - Existing (legacy) applicants remain valid with a NULL period.
     * - Unmapped records are surfaced via the "Belum Terpetakan" context filter
     *   and must be reconciled manually (no automatic calendar-year inference).
     */
    public function up(): void
    {
        Schema::table('pendaftars', function (Blueprint $table) {
            $table->foreignId('gelombang_id')
                ->nullable()
                ->after('user_id')
                ->constrained('gelombangs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftars', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gelombang_id');
        });
    }
};
