<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('admission_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->date('registration_start');
            $table->date('registration_end');
            $table->date('announcement_date')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['registration_start', 'registration_end']);
        });

        Schema::create('admission_waves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('registration_start');
            $table->date('registration_end');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['admission_period_id', 'name']);
        });

        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name')->unique();
            $table->string('degree', 10);
            $table->string('faculty')->nullable();
            $table->string('accreditation', 50)->nullable();
            $table->unsignedSmallInteger('quota')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('admission_paths', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('admission_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_path_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['admission_period_id', 'admission_path_id'], 'admission_fees_period_path_unique');
        });

        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->string('allowed_extensions', 100)->default('jpg,jpeg,png,pdf');
            $table->unsignedInteger('max_size_kb')->default(5120);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('account_number', 50);
            $table->string('account_holder');
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('admission_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_schedule_items');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('document_requirements');
        Schema::dropIfExists('admission_fees');
        Schema::dropIfExists('admission_paths');
        Schema::dropIfExists('study_programs');
        Schema::dropIfExists('admission_waves');
        Schema::dropIfExists('admission_periods');
        Schema::dropIfExists('academic_years');
    }
};
