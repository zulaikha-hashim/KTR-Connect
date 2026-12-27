<?php

namespace App\Support;

use App\Models\ResidentialRecord;
use App\Models\StudentCommitteePosition;
use App\Models\StudentParticipation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ResidentMeritLeaderboard
{
    public static function forCurrentResidents(): Collection
    {
        $residents = ResidentialRecord::query()
            ->with('student:id,student_id,name')
            ->get(['student_id', 'academic_session', 'semester', 'residential_status'])
            ->groupBy(fn (ResidentialRecord $record) => self::normalizeStudentId($record->student_id))
            ->map(fn (Collection $records) => $records->sortByDesc(
                fn (ResidentialRecord $record) => self::academicSequence($record),
            )->first())
            ->filter(fn (?ResidentialRecord $record) => $record?->residential_status === 'resident' && $record->student)
            ->mapWithKeys(fn (ResidentialRecord $record, $studentKey) => [
                $studentKey => [
                    'student_id' => $record->student->student_id,
                    'student_name' => $record->student->name,
                    'total_merit' => 0,
                ],
            ]);

        if ($residents->isEmpty()) {
            return collect();
        }

        foreach ([StudentParticipation::class, StudentCommitteePosition::class] as $model) {
            $model::query()
                ->whereIn(DB::raw('UPPER(TRIM(matric_number))'), $residents->keys()->all())
                ->get(['matric_number', 'assigned_points', 'awarded_points'])
                ->each(function ($record) use ($residents) {
                    $studentKey = self::normalizeStudentId($record->matric_number);
                    $student = $residents->get($studentKey);
                    $student['total_merit'] += (int) ($record->assigned_points ?? 0)
                        + (int) ($record->awarded_points ?? 0);
                    $residents->put($studentKey, $student);
                });
        }

        return $residents->values()
            ->sort(fn (array $first, array $second) => (
                $second['total_merit'] <=> $first['total_merit']
                ?: strcasecmp($first['student_name'], $second['student_name'])
                ?: strcasecmp($first['student_id'], $second['student_id'])
            ))
            ->values();
    }

    private static function normalizeStudentId(string $studentId): string
    {
        return mb_strtoupper(trim($studentId));
    }

    private static function academicSequence(ResidentialRecord $record): int
    {
        preg_match('/^(\d{4})\/\d{4}$/', $record->academic_session, $matches);

        return ((int) ($matches[1] ?? 0) * 2) + $record->semester;
    }
}
