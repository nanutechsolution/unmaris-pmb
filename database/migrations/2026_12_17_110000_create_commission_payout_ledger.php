<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 2A of the commission payout overhaul: the financial ledger
     * (payouts + items), the operational allocation projection, and the
     * idempotent synthesis of already-paid legacy commissions.
     *
     * Constraints are enforced by the database wherever MySQL can express
     * them (composite foreign keys, generated unique columns, CHECKs);
     * rules that need other rows' values remain service validations.
     * Existing application/commission data is never altered: synthesis only
     * reads commission snapshots and writes ledger/allocation rows.
     */
    public function up(): void
    {
        Schema::create('commission_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_number', 30)->unique();
            $table->foreignId('referrer_id')->constrained('referrers')->restrictOnDelete();
            $table->string('referrer_name_snapshot');
            $table->string('kind', 20);
            $table->unsignedBigInteger('reverses_payout_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('payment_method_name_snapshot')->nullable();
            $table->bigInteger('total_amount');
            $table->unsignedInteger('item_count')->default(0);
            $table->boolean('is_legacy')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transaction_reference', 100)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('paid_note', 500)->nullable();
            $table->string('correction_reason', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();

            $table->unsignedBigInteger('live_reverses_payout_id')->nullable()->storedAs(
                "CASE WHEN kind = 'reversal' AND status IN ('draft', 'paid') THEN reverses_payout_id ELSE NULL END",
            );
            $table->unique('live_reverses_payout_id', 'payouts_live_reverses_uniq');
            $table->unique(['id', 'referrer_id'], 'payouts_id_referrer_uniq');
            $table->index(['referrer_id', 'status'], 'payouts_referrer_status_idx');
            $table->index(['status', 'paid_at'], 'payouts_status_paid_idx');
            $table->index('reverses_payout_id', 'payouts_reverses_idx');
        });

        Schema::table('commission_payouts', function (Blueprint $table) {
            // A reversal may only ever point at a payout of the same referrer.
            $table->foreign(['reverses_payout_id', 'referrer_id'], 'fk_payouts_reverses_referrer')
                ->references(['id', 'referrer_id'])
                ->on('commission_payouts')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        DB::statement("ALTER TABLE `commission_payouts` ADD CONSTRAINT `chk_payout_kind_total` CHECK ((`kind` = 'payment' AND `total_amount` > 0) OR (`kind` = 'reversal' AND `total_amount` < 0))");
        DB::statement("ALTER TABLE `commission_payouts` ADD CONSTRAINT `chk_payout_reversal_ref` CHECK ((`kind` = 'payment' AND `reverses_payout_id` IS NULL) OR (`kind` = 'reversal' AND `reverses_payout_id` IS NOT NULL))");

        Schema::create('commission_payout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained('commission_payouts')->restrictOnDelete();
            $table->foreignId('commission_id')->constrained('referral_commissions')->restrictOnDelete();
            $table->foreignId('referrer_id')->constrained('referrers')->restrictOnDelete();
            $table->string('referrer_name_snapshot');
            $table->string('payout_kind', 20);
            $table->unsignedBigInteger('amount');
            $table->string('previous_commission_status', 30)->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('reverses_item_id')->nullable();
            $table->timestamps();

            $table->unsignedBigInteger('draft_commission_id')->nullable()->storedAs(
                "CASE WHEN status = 'draft' THEN commission_id ELSE NULL END",
            );
            $table->unsignedBigInteger('live_reverses_item_id')->nullable()->storedAs(
                "CASE WHEN status IN ('draft', 'paid') AND reverses_item_id IS NOT NULL THEN reverses_item_id ELSE NULL END",
            );
            $table->unique('draft_commission_id', 'payout_items_draft_commission_uniq');
            $table->unique('live_reverses_item_id', 'payout_items_live_reverses_uniq');
            $table->unique(['payout_id', 'commission_id'], 'payout_items_payout_commission_uniq');
            $table->unique(['id', 'commission_id'], 'payout_items_id_commission_uniq');
            $table->index(['commission_id', 'status'], 'payout_items_commission_status_idx');
            $table->index('reverses_item_id', 'payout_items_reverses_idx');
            $table->index('status', 'payout_items_status_idx');
        });

        Schema::table('commission_payout_items', function (Blueprint $table) {
            // Every item's referrer must equal its payout header's referrer.
            $table->foreign(['payout_id', 'referrer_id'], 'fk_pi_payout_referrer')
                ->references(['id', 'referrer_id'])
                ->on('commission_payouts')
                ->onDelete('restrict')
                ->onUpdate('restrict');

            // A reversal item may only reverse an item of the same commission.
            $table->foreign(['reverses_item_id', 'commission_id'], 'fk_pi_reverses_commission')
                ->references(['id', 'commission_id'])
                ->on('commission_payout_items')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        DB::statement('ALTER TABLE `commission_payout_items` ADD CONSTRAINT `chk_payout_item_amount_positive` CHECK (`amount` > 0)');
        DB::statement("ALTER TABLE `commission_payout_items` ADD CONSTRAINT `chk_payout_item_reversal_ref` CHECK ((`payout_kind` = 'payment' AND `reverses_item_id` IS NULL) OR (`payout_kind` = 'reversal' AND `reverses_item_id` IS NOT NULL))");

        Schema::create('commission_payout_allocations', function (Blueprint $table) {
            $table->unsignedBigInteger('commission_id')->primary();
            $table->foreign('commission_id')->references('id')->on('referral_commissions')->restrictOnDelete();
            $table->unsignedBigInteger('current_payout_item_id')->nullable()->unique('payout_alloc_current_item_uniq');
            $table->unsignedBigInteger('pending_reversal_item_id')->nullable()->unique('payout_alloc_pending_item_uniq');
            $table->string('state', 20)->default('unassigned');
            $table->boolean('is_anomalous')->default(false);
            $table->string('anomaly_note', 500)->nullable();
            $table->timestamps();

            $table->index('state', 'payout_alloc_state_idx');
            $table->index('is_anomalous', 'payout_alloc_anomalous_idx');
        });

        Schema::table('commission_payout_allocations', function (Blueprint $table) {
            $table->foreign(['current_payout_item_id', 'commission_id'], 'fk_palloc_current_commission')
                ->references(['id', 'commission_id'])
                ->on('commission_payout_items')
                ->onDelete('restrict')
                ->onUpdate('restrict');

            $table->foreign(['pending_reversal_item_id', 'commission_id'], 'fk_palloc_pending_commission')
                ->references(['id', 'commission_id'])
                ->on('commission_payout_items')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        DB::statement("ALTER TABLE `commission_payout_allocations` ADD CONSTRAINT `chk_payout_alloc_state` CHECK ((`state` IN ('unassigned', 'paid_legacy') AND `current_payout_item_id` IS NULL AND `pending_reversal_item_id` IS NULL) OR (`state` IN ('reserved', 'paid') AND `current_payout_item_id` IS NOT NULL AND `pending_reversal_item_id` IS NULL) OR (`state` = 'reversing' AND `current_payout_item_id` IS NOT NULL AND `pending_reversal_item_id` IS NOT NULL))");

        $report = $this->synthesizeLegacyPayouts();
        Log::info('[commission-payout-legacy] sintesis selesai', $report);
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_payout_allocations');
        Schema::dropIfExists('commission_payout_items');
        Schema::dropIfExists('commission_payouts');
    }

    /**
     * Delegates to LegacyCommissionPayoutSynthesizer so migration and
     * runtime catch-up share exactly one synthesis implementation.
     *
     * @return array{payouts_synthesized: int, paid_legacy: int, anomalies: int, allocations_created: int, allocations_updated: int}
     */
    public function synthesizeLegacyPayouts(): array
    {
        return app(\App\Services\LegacyCommissionPayoutSynthesizer::class)->run();
    }
};
