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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_info_id')->constrained('personal_infos')->onDelete('restrict');
            $table->decimal('nominal', 15, 2)->default('200000.00');
            $table->string('bukti_pembayaran')->nullable();
            $table->string('reference')->unique()->nullable();
            $table->enum('status_pembayaran', ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak', 'perlu_perbaikan', 'reject'])->default('belum_bayar');
            $table->timestamps();

            $table->unique(['personal_info_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};