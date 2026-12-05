<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_type', 20)->default('camaba')->after('role')->index();
            $table->string('unit_name')->nullable()->after('user_type');
            $table->timestamp('access_expires_at')->nullable()->after('is_active')->index();
            $table->string('scope_mode', 20)->default('scoped')->after('access_expires_at')->index();
        });

        // Existing staff keep their current level of access until an
        // administrator explicitly narrows it through the UI.
        DB::table('users')
            ->where('role', '!=', 'camaba')
            ->update([
                'user_type' => 'internal',
                'scope_mode' => 'all',
            ]);

        Schema::create('user_data_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('scope_type', 30);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'scope_type', 'scope_id'], 'user_data_scopes_unique');
            $table->index(['scope_type', 'scope_id'], 'user_data_scopes_target_index');
        });

        Schema::create('staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('task_type', 40)->index();
            $table->string('status', 20)->default('assigned')->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->date('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'application_id', 'task_type'], 'staff_assignments_unique');
            $table->index(['application_id', 'task_type', 'status'], 'staff_assignments_application_index');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('subject_type')->nullable()->after('application_id');
            $table->unsignedBigInteger('subject_id')->nullable()->after('subject_type');
            $table->json('before')->nullable()->after('metadata');
            $table->json('after')->nullable()->after('before');

            $table->index(['subject_type', 'subject_id'], 'activity_logs_subject_index');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->string('label')->nullable()->after('guard_name');
            $table->text('description')->nullable()->after('label');
            $table->boolean('is_system')->default(false)->after('description')->index();
            $table->boolean('is_active')->default(true)->after('is_system')->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_active');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('module', 50)->nullable()->after('guard_name')->index();
            $table->string('label')->nullable()->after('module');
            $table->boolean('is_dangerous')->default(false)->after('label')->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_dangerous');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->dropIndex(['is_dangerous']);
            $table->dropColumn(['module', 'label', 'is_dangerous', 'sort_order']);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex(['is_system']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['label', 'description', 'is_system', 'is_active', 'sort_order']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_subject_index');
            $table->dropColumn(['subject_type', 'subject_id', 'before', 'after']);
        });

        Schema::dropIfExists('staff_assignments');
        Schema::dropIfExists('user_data_scopes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['user_type']);
            $table->dropIndex(['access_expires_at']);
            $table->dropIndex(['scope_mode']);
            $table->dropColumn(['user_type', 'unit_name', 'access_expires_at', 'scope_mode']);
        });
    }
};
