<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fellow_duty_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fellow_id')
                ->nullable()
                ->constrained('pic_directory')
                ->nullOnDelete();
            $table->string('semester_label', 100);
            $table->unsignedTinyInteger('academic_week');
            $table->date('week_start_date');
            $table->date('week_end_date');
            $table->string('assigned_zone', 150);
            $table->string('assigned_blocks', 255);
            $table->string('duty_office_location', 255);
            $table->string('consultation_hours', 150);
            $table->string('emergency_hotline', 30)->nullable();
            $table->boolean('show_contact_details')->default(false);
            $table->timestamps();

            $table->unique(['semester_label', 'academic_week']);
            $table->index(['week_start_date', 'week_end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fellow_duty_rosters');
    }
};
