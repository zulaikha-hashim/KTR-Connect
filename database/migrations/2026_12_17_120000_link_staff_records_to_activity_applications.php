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
        ] as $name) {

            // Create the column only if it does not exist.
            if (!Schema::hasColumn($name, 'activity_application_id')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->foreignId('activity_application_id')
                        ->nullable();
                });
            }

            // Check whether the required foreign key already exists.
            $foreignKeys = collect(Schema::getForeignKeys($name));

            $hasForeignKey = $foreignKeys->contains(
                fn ($key) =>
                    $key['columns'] === ['activity_application_id'] &&
                    $key['foreign_table'] === 'activity_applications' &&
                    $key['foreign_columns'] === ['id']
            );

            if (!$hasForeignKey) {
                Schema::table($name, function (Blueprint $table) {
                    $table->foreign('activity_application_id')
                        ->references('id')
                        ->on('activity_applications')
                        ->restrictOnDelete();
                });
            }

            // Create the unique index only if it does not exist.
            $indexName = "{$name}_activity_matric_unique";

            if (!Schema::hasIndex(
                $name,
                ['activity_application_id', 'matric_number'],
                'unique'
            )) {
                Schema::table($name, function (Blueprint $table) use ($indexName) {
                    $table->unique(
                        ['activity_application_id', 'matric_number'],
                        $indexName
                    );
                });
            }
        }
    }

    public function down(): void
    {
        // Prevent accidental removal of existing activity links.
        throw new \RuntimeException(
            'This reconciliation migration cannot be safely rolled back.'
        );
    }
};