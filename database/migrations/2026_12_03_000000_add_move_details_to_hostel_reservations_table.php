<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hostel_reservations', function (Blueprint $table) {
            $table->foreignId('moved_to_reservation_id')
                ->nullable()
                ->constrained('hostel_reservations')
                ->restrictOnDelete();

            $table->foreignId('placement_changed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('placement_change_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hostel_reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('moved_to_reservation_id');
            $table->dropConstrainedForeignId('placement_changed_by');
            $table->dropColumn('placement_change_reason');
        });
    }
};