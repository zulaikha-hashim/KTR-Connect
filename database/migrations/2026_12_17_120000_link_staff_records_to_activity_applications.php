<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('activity_application_id')->nullable()
                    ->constrained('activity_applications')->restrictOnDelete();
                $table->unique(['activity_application_id', 'matric_number'], 'staff_activity_matric_unique');
            });
        }
    }

    public function down(): void
    {
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['activity_application_id']);
                $table->dropUnique('staff_activity_matric_unique');
                $table->dropColumn('activity_application_id');
            });
        }
    }
};
