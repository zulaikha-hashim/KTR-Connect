<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_merit_allocations', function (Blueprint $table) {
            $table->id();

            $table->string('matric_number', 40);

            $table->foreignId('activity_application_id')
                ->nullable()
                ->constrained('activity_applications')
                ->restrictOnDelete();

            $table->foreignId('merit_type_id')
                ->constrained('merit_types')
                ->restrictOnDelete();

            $table->unsignedInteger('points_awarded');

            // Reserved for the later QR attendance implementation.
            $table->unsignedBigInteger('attendance_id')
                ->nullable()
                ->unique();

            $table->timestamp('awarded_at');

            $table->timestamps();

            $table->index('matric_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_merit_allocations');
    }
};
