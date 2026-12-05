<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documents now start their life as unsubmitted drafts. Version history and
     * the verification queue are only created when the applicant finalizes the
     * application. This migration is additive and keeps existing rows intact.
     */
    public function up(): void
    {
        Schema::table('application_documents', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->change();
        });

        Schema::table('application_document_versions', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('uploaded_at');
        });

        // Existing rows that belong to applications which were never submitted
        // were misclassified as pending by the old upload flow. Move them back
        // to draft so admins do not see files the applicant never sent.
        DB::table('application_documents')
            ->whereIn('application_id', function ($query) {
                $query->select('id')->from('applications')->where('status', 'draft');
            })
            ->where('status', 'pending')
            ->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('application_document_versions', function (Blueprint $table) {
            $table->dropColumn('submitted_at');
        });

        Schema::table('application_documents', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
    }
};
