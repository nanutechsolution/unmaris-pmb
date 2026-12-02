<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pendaftars', function (Blueprint $table) {
            // Index for dashboard filtering by status
            $table->index('status_pendaftaran');
            // Index for payment reports
            $table->index('status_pembayaran');
            // Index for filtering by admission path
            $table->index('jalur_pendaftaran');
            // Index for scholarship queries
            $table->index('scholarship_id');
            // Index for locked record filtering
            $table->index('is_locked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftars', function (Blueprint $table) {
            $table->dropIndex('status_pendaftaran');
            $table->dropIndex('status_pembayaran');
            $table->dropIndex('jalur_pendaftaran');
            $table->dropIndex('scholarship_id');
            $table->dropIndex('is_locked');
        });
    }
};