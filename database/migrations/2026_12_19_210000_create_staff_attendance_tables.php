<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('staff_attendance_windows', function(Blueprint $t){
   $t->id(); $t->foreignId('academic_session_id'); $t->foreignId('activity_application_id');
   $t->dateTime('starts_at'); $t->dateTime('ends_at'); $t->dateTime('finalized_at')->nullable();
   $t->unique(['academic_session_id','activity_application_id'],'staff_attendance_activity_unique');
  });
  Schema::create('staff_attendance_entries', function(Blueprint $t){
   $t->id(); $t->foreignId('window_id')->constrained('staff_attendance_windows')->cascadeOnDelete();
   $t->string('matric_number'); $t->string('student_name'); $t->string('role'); $t->string('faculty')->nullable();
   $t->dateTime('present_at')->nullable(); $t->unsignedBigInteger('confirmed_by')->nullable();
   $t->unique(['window_id','matric_number']);
  });
 }
 public function down(): void { Schema::dropIfExists('staff_attendance_entries'); Schema::dropIfExists('staff_attendance_windows'); }
};
