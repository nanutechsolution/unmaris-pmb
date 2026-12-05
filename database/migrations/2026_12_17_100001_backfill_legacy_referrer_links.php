<?php

use App\Services\LegacyReferrerBackfillService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Conservative legacy referrer backfill (Phase 1).
     *
     * Only applications whose referrer snapshot carries a NIM/NIP
     * (referrer_internal_id) AND a category are auto-resolved, and only
     * within the same category. Name/contact similarity never merges
     * records. Snapshot fields are preserved untouched; the run only fills
     * referrer_id links and logs a measurable report.
     */
    public function up(): void
    {
        $report = app(LegacyReferrerBackfillService::class)->run();

        Log::info('[referrer-backfill] selesai', $report);
    }

    public function down(): void
    {
        // Non-destructive rollback: remove only the links. Snapshot data
        // and any referrer masters created by the backfill are kept.
        DB::table('applications')->whereNotNull('referrer_id')->update(['referrer_id' => null]);
        DB::table('referral_commissions')->whereNotNull('referrer_id')->update(['referrer_id' => null]);
    }
};
