<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'activity_participations',
        'student_participations',
        'student_committee_positions',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasColumn($tableName, 'current_college')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('current_college'));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasColumn($tableName, 'current_college')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->string('current_college')->nullable());
            }
        }
    }
};
