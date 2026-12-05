<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committee_members', function (Blueprint $table) {
            // Only members explicitly flagged here are exposed on the public
            // contact page; the committee remains the single source of truth.
            $table->boolean('is_public_contact')->default(false)->after('status')->index();
        });

        // The curated contact list in Settings is retired in favour of the
        // committee module. Clear the legacy rows so the public page cannot
        // show stale data.
        if (Schema::hasTable('contact_persons')) {
            DB::table('contact_persons')->delete();
        }
    }

    public function down(): void
    {
        Schema::table('committee_members', function (Blueprint $table) {
            $table->dropColumn('is_public_contact');
        });
    }
};
