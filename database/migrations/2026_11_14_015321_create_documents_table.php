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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_info_id')->constrained('personal_infos')->onDelete('cascade');
            $table->string('foto_path')->nullable();
            $table->string('ktp_path')->nullable();
            $table->string('akta_path')->nullable();
            $table->string('ijazah_path')->nullable();
            $table->string('transkrip_path')->nullable();
            $table->string('file_beasiswa')->nullable();
            $table->enum('jenis_dokumen', ['ijazah', 'skl'])->default('ijazah');
            $table->enum('doc_status', ['pending', 'verified', 'rejected'])->default('pending');

            $table->timestamps();

            $table->index(['personal_info_id', 'jenis_dokumen']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};