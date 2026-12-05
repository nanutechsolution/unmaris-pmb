<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New-flow PMB configuration and referral/commission records.
     *
     * All changes are additive: existing applications, payments, and their
     * history keep working. Historical applications are backfilled as
     * self-registered ("mandiri") because no referrer data existed before.
     */
    public function up(): void
    {
        Schema::create('admission_path_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_path_id')->constrained()->cascadeOnDelete();
            $table->foreignId('study_program_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['admission_period_id', 'admission_path_id', 'study_program_id'], 'path_period_program_unique');
            $table->index(['admission_period_id', 'admission_path_id', 'is_active'], 'app_path_prog_period_path_idx');
        });

        Schema::create('referral_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referral_commission_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_path_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referral_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['admission_path_id', 'referral_category_id'], 'commission_rule_path_category_unique');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('registration_source', 30)->nullable()->after('admission_path_id');
            $table->string('referrer_name')->nullable()->after('registration_source');
            $table->foreignId('referral_category_id')->nullable()->after('referrer_name')->constrained()->nullOnDelete();
            $table->string('referral_category_name')->nullable()->after('referral_category_id');
            $table->string('referrer_identity', 100)->nullable()->after('referral_category_name');
            $table->text('referrer_notes')->nullable()->after('referrer_identity');

            $table->index('registration_source');
            $table->index('referral_category_id');
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            // One commission record per registration, ever (snapshot fields
            // below keep the entitlement readable after master-data edits).
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admission_path_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('referral_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('referrer_name');
            $table->string('referral_category_name')->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->string('status', 30)->default('pending_approval')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_note', 500)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();
        });

        DB::table('applications')
            ->whereNull('registration_source')
            ->update(['registration_source' => 'mandiri']);
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['referral_category_id']);
            $table->dropColumn([
                'registration_source',
                'referrer_name',
                'referral_category_id',
                'referral_category_name',
                'referrer_identity',
                'referrer_notes',
            ]);
        });

        Schema::dropIfExists('referral_commission_rules');
        Schema::dropIfExists('referral_categories');
        Schema::dropIfExists('admission_path_programs');
    }
};
