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
        Schema::create('selection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_info_id')->constrained('personal_infos')->onDelete('cascade');
            $table->date('jadwal_ujian')->nullable();
            $table->string('lokasi_ujian')->nullable();
            $table->integer('nilai_ujian')->nullable();
            $table->text('catatan_penguji')->nullable();
            $table->date('jadwal_wawancara')->nullable();
            $table->string('pewawancara')->nullable();
            $table->integer('nilai_wawancara')->nullable();
            $table->text('catatan_wawancara')->nullable();

            $table->timestamps();

            $table->index(['personal_info_id', 'jadwal_ujian']);
            $table->index(['personal_info_id', 'nilai_ujian']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('selection_results');
    }
};