<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committees', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('is_active')->index();
        });

        Schema::table('committee_members', function (Blueprint $table) {
            // The assignment history must survive even if a committee is
            // removed by mistake outside the Livewire guard.
            $table->dropForeign(['committee_id']);
            $table->dropUnique('committee_members_committee_user_unique');
            $table->unsignedBigInteger('active_user_id')->nullable()->after('user_id');
        });

        DB::table('committee_members')
            ->where('status', 'active')
            ->update(['active_user_id' => DB::raw('user_id')]);

        Schema::table('committee_members', function (Blueprint $table) {
            // A user may have many ended assignments, but only one active
            // assignment per committee. MySQL allows multiple NULL values in a
            // unique index, so ended rows do not conflict.
            $table->unique(['committee_id', 'active_user_id'], 'committee_members_committee_active_user_unique');
            $table->index(['committee_id', 'user_id'], 'committee_members_committee_user_index');
            $table->foreign('committee_id')->references('id')->on('committees')->restrictOnDelete();
        });

        Schema::create('committee_decrees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->default('initial')->index();
            $table->string('number', 100);
            $table->date('decree_date');
            $table->json('snapshot');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['committee_id', 'number'], 'committee_decrees_committee_number_unique');
            $table->index(['committee_id', 'issued_at'], 'committee_decrees_committee_issued_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_decrees');

        Schema::table('committee_members', function (Blueprint $table) {
            $table->dropForeign(['committee_id']);
            $table->dropUnique('committee_members_committee_active_user_unique');
            $table->dropIndex('committee_members_committee_user_index');
        });

        Schema::table('committee_members', function (Blueprint $table) {
            $table->dropColumn('active_user_id');
            $table->unique(['committee_id', 'user_id'], 'committee_members_committee_user_unique');
            $table->foreign('committee_id')->references('id')->on('committees')->cascadeOnDelete();
        });

        Schema::table('committees', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
    }
};
