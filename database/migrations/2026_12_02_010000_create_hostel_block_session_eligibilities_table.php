<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_block_session_eligibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hostel_block_id')
                ->constrained('hostel_blocks', indexName: 'hostel_block_eligibility_block_fk')
                ->cascadeOnDelete();
            $table->foreignId('hostel_academic_session_id')
                ->constrained('hostel_academic_sessions', indexName: 'hostel_block_eligibility_session_fk')
                ->cascadeOnDelete();
            $table->enum('designated_gender', ['male', 'female']);
            $table->timestamps();

            $table->unique(
                ['hostel_block_id', 'hostel_academic_session_id'],
                'hostel_block_session_eligibility_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_block_session_eligibilities');
    }
};
