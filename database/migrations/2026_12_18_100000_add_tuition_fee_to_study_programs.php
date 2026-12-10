<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_programs', function (Blueprint $table) {
            // Biaya pendidikan per program studi dari brosur resmi PMB.
            // Null berarti belum ditetapkan panitia; tidak dipakai untuk
            // menagih biaya pendaftaran (tetap lewat AdmissionFee per jalur).
            $table->decimal('tuition_fee', 15, 2)->nullable()->after('quota');
        });
    }

    public function down(): void
    {
        Schema::table('study_programs', function (Blueprint $table) {
            $table->dropColumn('tuition_fee');
        });
    }
};
