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
        Schema::create('academic_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_info_id')->constrained('personal_infos')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('asal_sekolah')->nullable();
            $table->integer('tahun_lulus')->nullable();
            $table->string('pilihan_prodi_1')->nullable();
            $table->string('pilihan_prodi_2')->nullable();
            $table->string('status_pilihan_1')->nullable();
            $table->string('status_pilihan_2')->nullable();
            $table->string('prodi_diterima')->nullable();
            $table->string('rekomendasi_prodi')->nullable();

            $table->timestamps();

            $table->index(['personal_info_id', 'tahun_lulus']);
            $table->index(['user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_histories');
    }
};