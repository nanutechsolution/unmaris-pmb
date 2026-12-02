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
        Schema::create('family_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_info_id')->constrained('personal_infos')->onDelete('cascade');
            $table->string('nama_ayah');
            $table->string('nik_ayah')->nullable();
            $table->enum('status_ayah', ['Hidup', 'Meninggal']);
            $table->string('pendidikan_ayah')->nullable();
            $table->string('pekerjaan_ayah')->nullable();
            $table->string('nama_ibu');
            $table->string('nik_ibu')->nullable();
            $table->enum('status_ibu', ['Hidup', 'Meninggal']);
            $table->string('pendidikan_ibu')->nullable();
            $table->string('pekerjaan_ibu')->nullable();

            $table->timestamps();

            $table->index(['personal_info_id', 'status_ayah']);
            $table->index(['personal_info_id', 'status_ibu']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('family_infos');
    }
};