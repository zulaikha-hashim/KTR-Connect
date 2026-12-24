<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('awarded_points')->nullable();
                $table->unsignedInteger('awarded_merit_biru')->nullable();
                $table->unsignedInteger('awarded_merit_merah')->nullable();
                $table->unsignedInteger('assigned_points')->default(0);
            });
        }
    }
    public function down(): void {
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['awarded_points', 'awarded_merit_biru', 'awarded_merit_merah', 'assigned_points']));
        }
    }
};
