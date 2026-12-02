<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive migration: adds the academic year label to the PMB admission period.
     *
     * Nullable on purpose:
     * - Existing (legacy) gelombang rows keep working without a value.
     * - Backfill is a separate, auditable step (no inference from calendar year).
     */
    public function up(): void
    {
        Schema::table('gelombangs', function (Blueprint $table) {
            $table->string('tahun_akademik', 20)->nullable()->after('nama_gelombang');
        });
    }

    public function down(): void
    {
        Schema::table('gelombangs', function (Blueprint $table) {
            $table->dropColumn('tahun_akademik');
        });
    }
};
