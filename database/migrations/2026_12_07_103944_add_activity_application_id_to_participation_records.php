<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participation_import_batches', function (Blueprint $table) {
            $table->foreignId('activity_application_id')
                ->nullable()
                ->constrained('activity_applications')
                ->restrictOnDelete();
        });

        Schema::table('student_participations', function (Blueprint $table) {
            $table->foreignId('activity_application_id')
                ->nullable()
                ->constrained('activity_applications')
                ->restrictOnDelete();
        });

        Schema::table('student_committee_positions', function (Blueprint $table) {
            $table->foreignId('activity_application_id')
                ->nullable()
                ->constrained('activity_applications')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_committee_positions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activity_application_id');
        });

        Schema::table('student_participations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activity_application_id');
        });

        Schema::table('participation_import_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activity_application_id');
        });
    }
};
