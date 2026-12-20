<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('participation_import_batches', function (Blueprint $table) {
            $table->string('purpose', 20)->default('registration');
        });
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('awarded_import_batch_id')->nullable()->constrained('participation_import_batches')->nullOnDelete();
            });
        }
    }
    public function down(): void {
        foreach (['student_participations', 'student_committee_positions'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('awarded_import_batch_id'));
        }
        Schema::table('participation_import_batches', fn (Blueprint $table) => $table->dropColumn('purpose'));
    }
};
