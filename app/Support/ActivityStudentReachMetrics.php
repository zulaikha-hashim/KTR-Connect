<?php

namespace App\Support;

use App\Models\ActivityParticipation;
use Illuminate\Database\Eloquent\Builder;

final class ActivityStudentReachMetrics
{
    public static function forApplications(Builder $applications): array
    {
        $collegeRegistrations = ActivityParticipation::query()
            ->whereIn('activity_application_id', (clone $applications)->select('id'))
            ->selectRaw('current_college, COUNT(*) as registrations, SUM(merit_allocation) as merit_points')
            ->groupBy('current_college')
            ->get();
        $studentReach = [
            'ktr' => ['registrations' => 0, 'meritPoints' => 0],
            'other' => ['registrations' => 0, 'meritPoints' => 0],
            'unspecified' => ['registrations' => 0, 'meritPoints' => 0],
            'otherColleges' => [],
        ];

        foreach ($collegeRegistrations as $collegeRegistration) {
            $collegeName = trim((string) $collegeRegistration->current_college);
            $collegeKey = $collegeName === ''
                ? 'unspecified'
                : (preg_match('/(^|[^a-z0-9])ktr([^a-z0-9]|$)/i', $collegeName) === 1
                    || str_contains(strtolower($collegeName), 'kolej tun razak')
                    ? 'ktr'
                    : 'other');
            $registrationCount = (int) $collegeRegistration->registrations;
            $meritPoints = (int) $collegeRegistration->merit_points;
            $studentReach[$collegeKey]['registrations'] += $registrationCount;
            $studentReach[$collegeKey]['meritPoints'] += $meritPoints;

            if ($collegeKey === 'other') {
                $studentReach['otherColleges'][] = [
                    'name' => $collegeName,
                    'registrations' => $registrationCount,
                ];
            }
        }

        $studentReach['otherColleges'] = collect($studentReach['otherColleges'])
            ->sortByDesc('registrations')
            ->take(5)
            ->values();

        return $studentReach;
    }
}
