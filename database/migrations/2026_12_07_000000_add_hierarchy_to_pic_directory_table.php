<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pic_directory', function (Blueprint $table) {
            $table->unsignedSmallInteger('level')->nullable()->after('role');
            $table->foreignId('parent_id')
                ->nullable()
                ->after('level')
                ->constrained('pic_directory')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pic_directory', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('level');
        });
    }
};
