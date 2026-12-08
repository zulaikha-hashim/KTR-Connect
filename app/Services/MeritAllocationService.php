<?php
namespace App\Services;

use App\Models\MeritType;
use App\Models\ProgrammeAttendance;
use App\Models\StudentMeritAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeritAllocationService
{
    // Must be invoked within the staff confirmation transaction.
    public function awardForConfirmedAttendance(ProgrammeAttendance $attendance): StudentMeritAllocation
    {
        if ($attendance->status !== 'confirmed' || !$attendance->confirmed_at || !$attendance->verified_by) {
            throw ValidationException::withMessages(['attendance' => 'Only staff-verified attendance can earn merit.']);
        }
        $code = match (strtoupper($attendance->role)) {
            'PARTICIPANT' => 'MERAH',
            'AJK', 'HOD', 'MT' => 'BIRU',
            default => throw ValidationException::withMessages(['role' => 'Unknown merit role.']),
        };
        $type = MeritType::where('code', $code)->first();
        if (!$type) throw ValidationException::withMessages(['merit' => "Configure merit code {$code} first."]);
        return StudentMeritAllocation::query()->createOrFirst(
            ['activity_application_id' => $attendance->activity_application_id, 'matric_number' => $attendance->matric_number],
            ['attendance_id' => $attendance->id, 'merit_type_id' => $type->id, 'points_awarded' => $type->points, 'awarded_at' => $attendance->confirmed_at],
        );
    }
}
