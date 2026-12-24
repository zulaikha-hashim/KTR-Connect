<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fellow_duty_rosters', function (Blueprint $table) {
            $table->foreignId('academic_session_id')
                ->nullable()
                ->constrained('academic_sessions')
                ->nullOnDelete();
            $table->string('duty_period', 100)->nullable();
            $table->foreignId('replacement_fellow_id')
                ->nullable()
                ->constrained('pic_directory')
                ->nullOnDelete();
            $table->string('primary_status', 20)->default('Available');
            $table->string('replacement_status', 20)->default('Available');
            $table->unique(
                ['academic_session_id', 'academic_week'],
                'fellow_roster_session_week_unique',
            );
        });

        Schema::create('fellow_duty_roster_standbys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fellow_duty_roster_id')
                ->constrained('fellow_duty_rosters')
                ->cascadeOnDelete();
            $table->foreignId('pic_directory_id')
                ->nullable()
                ->constrained('pic_directory')
                ->nullOnDelete();
            $table->string('status', 20)->default('On Standby');
            $table->timestamps();
            $table->unique(
                ['fellow_duty_roster_id', 'pic_directory_id'],
                'fellow_roster_standby_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fellow_duty_roster_standbys');

        Schema::table('fellow_duty_rosters', function (Blueprint $table) {
            $table->dropUnique('fellow_roster_session_week_unique');
            $table->dropForeign(['academic_session_id']);
            $table->dropForeign(['replacement_fellow_id']);
            $table->dropColumn([
                'academic_session_id',
                'duty_period',
                'replacement_fellow_id',
                'primary_status',
                'replacement_status',
            ]);
        });
    }
};
