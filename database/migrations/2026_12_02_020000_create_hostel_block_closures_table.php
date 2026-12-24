<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_block_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_block_id')->constrained()->restrictOnDelete();
            $table->foreignId('hostel_academic_session_id')
                ->constrained('hostel_academic_sessions')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('end_reason')->nullable();
            $table->timestamps();

            $table->index(
                ['hostel_block_id', 'hostel_academic_session_id', 'ended_at'],
                'hostel_closure_block_session_end'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_block_closures');
    }
};
