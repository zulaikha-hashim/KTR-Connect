<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'student_participations',
            'student_committee_positions'
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('gender', 32)->nullable();
                $table->string('ic_number', 32)->nullable();
                $table->string('phone_number', 32)->nullable();
                $table->string('faculty', 255)->nullable();
                $table->string('current_college', 255)->nullable();
                $table->string('student_email', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'student_participations',
            'student_committee_positions'
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'gender',
                    'ic_number',
                    'phone_number',
                    'faculty',
                    'current_college',
                    'student_email',
                ]);
            });
        }
    }
};