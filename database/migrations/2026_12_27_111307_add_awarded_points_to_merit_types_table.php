<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
    {
        Schema::table('merit_types', function (Blueprint $table) {
            $table->integer('awarded_points')->default(0)->after('points');
        });
    }

public function down(): void
    {
        Schema::table('merit_types', function (Blueprint $table) {
            $table->dropColumn('awarded_points');
        });
    }
};
