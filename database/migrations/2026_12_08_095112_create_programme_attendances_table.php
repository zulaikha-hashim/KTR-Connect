<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_attendances', function (Blueprint $table) {
            $table->id();

            // Programme being attended
            $table->foreignId('activity_application_id')
                ->constrained('activity_applications')
                ->restrictOnDelete();

            // Student information
            $table->string('matric_number', 40);
            $table->string('student_name');

            // PARTICIPANT, AJK, HOD or MT
            $table->string('role', 20);

            // Attendance tracking
            $table->string('status', 20)->default('pending');

            // Staff member who confirmed attendance
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Exact attendance confirmation time
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            // One attendance per student per programme
            $table->unique(
                ['activity_application_id', 'matric_number'],
                'programme_student_attendance_unique'
            );

            $table->index(['activity_application_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_attendances');
    }
};
