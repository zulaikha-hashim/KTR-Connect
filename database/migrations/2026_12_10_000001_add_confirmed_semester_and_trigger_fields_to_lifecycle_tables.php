<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residential_records', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable();
            $table->date('semester_completed_at')->nullable();
            $table->unique(
                ['student_id', 'academic_session', 'semester'],
                'residential_records_student_session_semester_unique',
            );
        });

        Schema::table('account_status_history', function (Blueprint $table) {
            $table->foreignId('residential_record_id')
                ->nullable()
                ->constrained('residential_records')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('account_status_history', function (Blueprint $table) {
            $table->dropConstrainedForeignId('residential_record_id');
        });

        Schema::table('residential_records', function (Blueprint $table) {
            $table->dropUnique('residential_records_student_session_semester_unique');
            $table->dropColumn(['confirmed_at', 'semester_completed_at']);
        });
    }
};
