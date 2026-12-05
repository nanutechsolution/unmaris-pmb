<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 of the referrer/commission overhaul: centralized referrer
     * masters, application/commission links, and append-only audit trails.
     *
     * Strictly additive: historical snapshot columns on applications and
     * commissions are never altered or dropped by this migration.
     */
    public function up(): void
    {
        Schema::create('referrers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            // NIM/NIP where applicable. Deliberately NOT unique: the same
            // person may legitimately hold records under legacy categories,
            // and identity resolution is a governed process (see the
            // backfill migration), not a blanket constraint.
            $table->string('internal_id', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['referral_category_id', 'is_active'], 'referrers_category_active_idx');
            $table->index('internal_id', 'referrers_internal_id_idx');
            $table->index('name', 'referrers_name_idx');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('referrer_id')->nullable()->after('referral_category_id')
                ->constrained('referrers')->nullOnDelete();
            $table->index('referrer_id', 'applications_referrer_idx');
        });

        Schema::table('referral_commissions', function (Blueprint $table) {
            $table->foreignId('referrer_id')->nullable()->after('application_id')
                ->constrained('referrers')->restrictOnDelete();
            $table->foreignId('commission_rule_id')->nullable()->after('referrer_id')
                ->constrained('referral_commission_rules')->nullOnDelete();
            // temporary = recording error that may be corrected and reopened;
            // final = genuinely not entitled, never reactivatable.
            $table->string('cancellation_type', 30)->nullable()->after('cancellation_reason');
            $table->foreignId('referrer_changed_by')->nullable()->after('cancellation_type')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('referrer_changed_at')->nullable()->after('referrer_changed_by');

            $table->index('referrer_id', 'commissions_referrer_idx');
            $table->index('cancellation_type', 'commissions_cancel_type_idx');
        });

        Schema::create('referral_commission_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_commission_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('event_type', 50);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['referral_commission_id', 'created_at'], 'comm_histories_comm_created_idx');
            $table->index('event_type', 'comm_histories_event_idx');
        });

        Schema::create('referrer_link_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['application_id', 'created_at'], 'ref_link_reviews_app_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrer_link_reviews');
        Schema::dropIfExists('referral_commission_histories');

        Schema::table('referral_commissions', function (Blueprint $table) {
            $table->dropForeign(['referrer_changed_by']);
            $table->dropForeign(['commission_rule_id']);
            $table->dropForeign(['referrer_id']);
            $table->dropColumn([
                'referrer_id',
                'commission_rule_id',
                'cancellation_type',
                'referrer_changed_by',
                'referrer_changed_at',
            ]);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['referrer_id']);
            $table->dropColumn('referrer_id');
        });

        Schema::dropIfExists('referrers');
    }
};
