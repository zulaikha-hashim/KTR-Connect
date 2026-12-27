<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_id', 64)->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('programme')->nullable();
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('activity_name');
            $table->string('category')->nullable();
            $table->date('activity_date')->nullable();
            $table->string('organiser')->nullable();
            $table->unsignedSmallInteger('merit_point_rule')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('student_id', 64)->nullable()->unique()->after('id');
            $table->string('account_status')->default('active')->index();
            $table->foreign('student_id')->references('student_id')->on('students')->nullOnDelete();
        });

        Schema::create('residential_records', function (Blueprint $table) {
            $table->id();
            $table->string('student_id', 64);
            $table->string('academic_session', 32);
            $table->unsignedTinyInteger('semester');
            $table->string('residential_status');
            $table->date('placement_start_date')->nullable();
            $table->date('placement_end_date')->nullable();
            $table->string('source_reference')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('student_id')->on('students')->restrictOnDelete();
            $table->index(['student_id', 'academic_session', 'semester']);
        });

        Schema::create('merit_records', function (Blueprint $table) {
            $table->id();
            $table->string('student_id', 64);
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->unsignedSmallInteger('points');
            $table->string('status')->default('pending');
            $table->date('award_date')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('student_id')->on('students')->restrictOnDelete();
            $table->index(['student_id', 'status']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action_type');
            $table->text('description')->nullable();
            $table->timestamp('logged_at')->useCurrent();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['action_type', 'logged_at']);
        });

        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->json('result_counts')->nullable();
            $table->string('status');
            $table->text('error_details')->nullable();
            $table->timestamps();

            $table->index(['source', 'started_at']);
        });

        Schema::create('account_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->text('reason')->nullable();
            $table->timestamp('effective_at');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_status_history');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('merit_records');
        Schema::dropIfExists('residential_records');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropUnique(['student_id']);
            $table->dropIndex('users_account_status_index');
            $table->dropColumn(['student_id', 'account_status']);
        });

        Schema::dropIfExists('activities');
        Schema::dropIfExists('students');
    }
};
