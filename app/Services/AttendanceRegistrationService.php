<?php

namespace App\Services;

use App\Models\ActivityApplication;
use App\Models\ProgrammeAttendance;
use App\Models\StudentCommitteePosition;
use App\Models\StudentParticipation;
use Illuminate\Support\Facades\DB;

class AttendanceRegistrationService
{
    public function syncProgramme(int $programmeId): int
    {
        ActivityApplication::findOrFail($programmeId);

        return DB::transaction(function () use ($programmeId) {

            $students = [];

            // Step 1: Load general participants.
            $participants = StudentParticipation::query()
                ->where('activity_application_id', $programmeId)
                ->orderBy('id')
                ->get();

            foreach ($participants as $participant) {
                $matric = strtoupper(
                    trim($participant->matric_number)
                );

                $students[$matric] = [
                    'matric_number' => $matric,
                    'student_name' => $participant->student_name,
                    'role' => 'PARTICIPANT',
                ];
            }

            // Step 2: Load committee members.
            // Committee takes priority over participant.
            $committees = StudentCommitteePosition::query()
                ->where('activity_application_id', $programmeId)
                ->orderBy('id')
                ->get();

            foreach ($committees as $committee) {
                $matric = strtoupper(
                    trim($committee->matric_number)
                );

                $role = strtoupper(trim($committee->position));

                if (!in_array($role, ['AJK', 'HOD', 'MT'], true)) {
                    continue;
                }

                $students[$matric] = [
                    'matric_number' => $matric,
                    'student_name' => $committee->student_name,
                    'role' => $role,
                ];
            }

            // Step 3: Create attendance registrations.
            $created = 0;

            foreach ($students as $student) {
                $attendance = ProgrammeAttendance::query()
                    ->createOrFirst(
                        [
                            'activity_application_id' => $programmeId,
                            'matric_number' => $student['matric_number'],
                        ],
                        [
                            'student_name' => $student['student_name'],
                            'role' => $student['role'],
                            'status' => 'pending',
                        ]
                    );

                if ($attendance->wasRecentlyCreated) {
                    $created++;
                } elseif ($attendance->status === 'pending') {
                    // Keep pending records synchronized.
                    // Never overwrite confirmed attendance.
                    $attendance->update([
                        'student_name' => $student['student_name'],
                        'role' => $student['role'],
                    ]);
                }
            }

            // Remove orphaned PENDING attendance after a registration file is deleted.
            // Confirmed attendance and awarded merit are never silently removed.
            $current = array_keys($students);
            $orphans = ProgrammeAttendance::query()
                ->where('activity_application_id', $programmeId)
                ->where('status', 'pending');
            if ($current) $orphans->whereNotIn('matric_number', $current);
            $orphans->delete();
            return $created;
        });
    }
}
