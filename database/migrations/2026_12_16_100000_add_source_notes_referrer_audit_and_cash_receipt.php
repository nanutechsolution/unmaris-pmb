<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive changes for the revised PMB flow:
     * - free-text note when the info source is "Lainnya"
     * - internal referrer audit columns (officer-recorded referrers)
     * - cash payment method flag + official receipt numbers
     * Existing rows and historical values are preserved.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->text('registration_source_notes')->nullable()->after('referrer_notes');
            $table->string('referrer_internal_id', 100)->nullable()->after('referrer_identity');
            $table->foreignId('referrer_recorded_by')->nullable()->after('referrer_internal_id')->constrained('users')->nullOnDelete();
            $table->timestamp('referrer_recorded_at')->nullable()->after('referrer_recorded_by');
            $table->foreignId('referrer_verified_by')->nullable()->after('referrer_recorded_at')->constrained('users')->nullOnDelete();
            $table->timestamp('referrer_verified_at')->nullable()->after('referrer_verified_by');
        });

        // Historical referrers (previously entered by applicants) keep their
        // data; only the recording time is approximated from the row update.
        DB::table('applications')
            ->whereNotNull('referrer_name')
            ->whereNull('referrer_recorded_at')
            ->update(['referrer_recorded_at' => DB::raw('updated_at')]);

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->boolean('is_cash')->default(false)->after('is_active');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_number', 30)->nullable()->unique()->after('invoice_number');
            $table->timestamp('receipt_issued_at')->nullable()->after('receipt_number');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['receipt_number', 'receipt_issued_at']);
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('is_cash');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['referrer_recorded_by']);
            $table->dropForeign(['referrer_verified_by']);
            $table->dropColumn([
                'registration_source_notes',
                'referrer_internal_id',
                'referrer_recorded_by',
                'referrer_recorded_at',
                'referrer_verified_by',
                'referrer_verified_at',
            ]);
        });
    }
};
