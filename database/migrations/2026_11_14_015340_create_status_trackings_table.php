<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('status_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('status_pendaftaran', ['draft', 'submit', 'verifikasi', 'lulus', 'gagal', 'perbaikan'])->default('draft');
            $table->enum('status_pembayaran', ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak', 'perlu_perbaikan', 'reject'])->default('belum_bayar');
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_synced')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'status_pendaftaran']);
            $table->index(['user_id', 'status_pembayaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_trackings');
    }
};