<?php

namespace App\Support;

use App\Models\ActivityParticipation;
use Illuminate\Database\Eloquent\Builder;

final class ActivityParticipationMetrics
{
    public static function forApplications(Builder $applications): array
    {
        $summary = ActivityParticipation::query()
            ->whereIn('activity_application_id', (clone $applications)->select('id'))
            ->selectRaw('COUNT(*) as registrations, COALESCE(SUM(merit_allocation), 0) as merit_points')
            ->first();

        return [
            'registrations' => (int) $summary->registrations,
            'meritPoints' => (int) $summary->merit_points,
        ];
    }
}
