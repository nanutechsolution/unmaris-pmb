<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah_provinces', function (Blueprint $table) {
            $table->id();
            $table->string('code', 2)->unique();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('wilayah_regencies', function (Blueprint $table) {
            $table->id();
            $table->string('province_code', 2)->index();
            $table->string('code', 5)->unique();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('wilayah_districts', function (Blueprint $table) {
            $table->id();
            $table->string('regency_code', 5)->index();
            $table->string('code', 8)->unique();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('wilayah_villages', function (Blueprint $table) {
            $table->id();
            $table->string('district_code', 8)->index();
            $table->string('code', 13)->unique();
            $table->string('name', 100)->index();
            $table->string('postal_code', 5)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah_villages');
        Schema::dropIfExists('wilayah_districts');
        Schema::dropIfExists('wilayah_regencies');
        Schema::dropIfExists('wilayah_provinces');
    }
};
