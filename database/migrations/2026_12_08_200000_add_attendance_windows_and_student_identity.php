<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('activity_applications', function (Blueprint $table) {
            $table->dateTime('attendance_starts_at')->nullable();
            $table->dateTime('attendance_ends_at')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('matric_number', 40)->nullable()->unique();
            $table->string('student_photo_path')->nullable();
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['matric_number','student_photo_path']));
        Schema::table('activity_applications', fn (Blueprint $table) => $table->dropColumn(['attendance_starts_at','attendance_ends_at']));
    }
};
