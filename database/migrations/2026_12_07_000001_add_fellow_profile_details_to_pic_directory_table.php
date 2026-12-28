<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pic_directory', function (Blueprint $table) {
            $table->string('whatsapp_number', 30)->nullable()->after('contact_number');
            $table->string('faculty_department')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('pic_directory', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'faculty_department']);
        });
    }
};
