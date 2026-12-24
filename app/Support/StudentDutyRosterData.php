<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class StudentDutyRosterData
{
    private const OFFICE_CONTACT = [
        'name' => 'KTR College Office',
        'phone' => 'Extension 30128',
        'phone_link' => '30128',
    ];

    public function currentAssignment(?CarbonImmutable $date = null): ?array
    {
        $date ??= CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $session = $this->currentSession();

        if (! $session) {
            return null;
        }

        return $this->assignmentForSession($session, $date);
    }

    public function assignmentForSession(
        AcademicSession $session,
        ?CarbonImmutable $date = null,
    ): ?array {
        $date ??= CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $roster = $this->rosterQuery($session)
            ->whereDate('week_start_date', '<=', $date->toDateString())
            ->whereDate('week_end_date', '>=', $date->toDateString())
            ->orderByDesc('week_start_date')
            ->first();

        return $roster ? $this->formatAssignment($roster, $session) : null;
    }

    public function forDate(?CarbonImmutable $date = null): array
    {
        $date ??= CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $session = $this->currentSession();

        if (! $session) {
            return [
                'academicSession' => null,
                'currentAssignment' => null,
                'semesterRoster' => [],
                'statusMessage' => 'No current academic session has been configured.',
            ];
        }

        $rosters = $this->rosterQuery($session)
            ->orderBy('academic_week')
            ->get();
        $currentRoster = $rosters->first(
            fn (FellowDutyRoster $roster) => $this->containsDate($roster, $date),
        );

        return [
            'academicSession' => [
                'id' => $session->id,
                'name' => $session->name,
            ],
            'currentAssignment' => $currentRoster
                ? $this->formatAssignment($currentRoster, $session)
                : null,
            'semesterRoster' => $rosters
                ->map(fn (FellowDutyRoster $roster) => $this->formatScheduleRow($roster, $date))
                ->values()
                ->all(),
            'statusMessage' => $rosters->isEmpty()
                ? 'No duty assignments have been published for this academic session.'
                : null,
        ];
    }

    private function currentSession(): ?AcademicSession
    {
        return AcademicSession::query()
            ->where('is_current', true)
            ->orderByDesc('id')
            ->first();
    }

    private function rosterQuery(AcademicSession $session): Builder
    {
        return FellowDutyRoster::query()
            ->with(['fellow', 'replacementFellow', 'standbyFellows'])
            ->where(function ($query) use ($session) {
                $query->where('academic_session_id', $session->id)
                    ->orWhere(function ($legacy) use ($session) {
                        $legacy->whereNull('academic_session_id')
                            ->where('semester_label', 'like', '%'.$session->name.'%');
                    });
            });
    }

    private function formatAssignment(FellowDutyRoster $roster, AcademicSession $session): array
    {
        $primary = $roster->fellow_id
            ? $this->formatPerson($roster->fellow, $roster, $roster->primary_status)
            : null;
        $replacement = $roster->replacement_fellow_id
            ? $this->formatPerson($roster->replacementFellow, $roster, $roster->replacement_status)
            : null;
        $standbys = $roster->standbyFellows
            ->map(fn (PicDirectory $person) => $this->formatPerson(
                $person,
                $roster,
                $person->pivot->status,
            ))
            ->values();
        $primaryForDisplay = $primary ?? [
            'name' => 'Personnel no longer available',
            'role' => null,
            'photo_url' => null,
            'status' => $roster->primary_status,
        ];

        $active = null;
        $activeRole = null;

        if ($primary && $primary['status'] === 'Available') {
            $active = $primary;
            $activeRole = 'Primary Fellow';
        } elseif ($replacement && $replacement['status'] === 'Available') {
            $active = $replacement;
            $activeRole = 'Replacement Fellow';
        } else {
            $active = $standbys->first(
                fn (array $person) => in_array($person['status'], ['Available', 'On Standby'], true),
            );
            if ($active) {
                $activeRole = 'Standby Personnel';
            }
        }

        return [
            'academic_session' => $session->name,
            'academic_week' => $roster->academic_week,
            'duty_period' => $roster->duty_period,
            'week_start_date' => $roster->week_start_date?->toDateString(),
            'week_end_date' => $roster->week_end_date?->toDateString(),
            'primary_fellow' => $primaryForDisplay,
            'replacement_fellow' => $replacement,
            'standby_personnel' => $standbys->all(),
            'active_fellow' => $active,
            'active_role' => $activeRole,
            'all_personnel_unavailable' => $active === null,
            'office_contact' => $active === null ? self::OFFICE_CONTACT : null,
            'primary_status' => $roster->primary_status,
            'replacement_status' => $roster->replacement_status,
            'assigned_zone' => $roster->assigned_zone,
            'assigned_blocks' => $roster->assigned_blocks,
            'duty_office_location' => $roster->duty_office_location,
            'consultation_hours' => $roster->consultation_hours,
            'emergency_hotline' => $roster->show_contact_details
                ? $roster->emergency_hotline
                : null,
            'contact_details_visible' => $roster->show_contact_details,
        ];
    }

    private function formatScheduleRow(FellowDutyRoster $roster, CarbonImmutable $date): array
    {
        $assignment = $this->formatAssignment(
            $roster,
            $roster->academicSession,
        );
        $isCurrent = $this->containsDate($roster, $date);

        return [
            'id' => $roster->id,
            'academic_week' => $roster->academic_week,
            'duty_period' => $roster->duty_period,
            'week_start_date' => $assignment['week_start_date'],
            'week_end_date' => $assignment['week_end_date'],
            'primary_fellow' => $assignment['primary_fellow']['name'] ?? 'Personnel no longer available',
            'primary_status' => $assignment['primary_status'],
            'replacement_fellow' => $assignment['replacement_fellow']['name'] ?? 'Not assigned',
            'replacement_status' => $assignment['replacement_status'],
            'standby_personnel' => collect($assignment['standby_personnel'])
                ->map(fn (array $person) => $person['name'].' ('.$person['status'].')')
                ->implode(', '),
            'covered_blocks' => $assignment['assigned_blocks'],
            'contact_channel' => $this->contactChannel($roster),
            'duty_status' => $assignment['active_fellow']
                ? $assignment['active_role'].': '.$assignment['active_fellow']['name']
                : 'No duty personnel available',
            'is_current' => $isCurrent,
            'status' => $isCurrent
                ? ($assignment['active_fellow'] ? 'On Active Duty' : 'Office Contact')
                : ($date->lt($roster->week_start_date) ? 'Upcoming' : 'Completed'),
        ];
    }

    private function formatPerson(
        PicDirectory $person,
        FellowDutyRoster $roster,
        ?string $status,
    ): array {
        $data = [
            'name' => $person->exists ? $person->name : 'Personnel no longer available',
            'role' => $person->role,
            'photo_url' => $person->photo_path
                ? Storage::disk('public')->url($person->photo_path)
                : null,
            'status' => $status,
        ];

        if ($roster->show_contact_details && $person->exists) {
            $data['email'] = $person->email;
            $data['phone'] = $person->contact_number;
        }

        return $data;
    }

    private function contactChannel(FellowDutyRoster $roster): string
    {
        if (! $roster->show_contact_details) {
            return 'Contact KTR College Office';
        }

        $channels = collect([
            $roster->fellow?->email ? $roster->fellow->name.' · Email' : null,
            $roster->fellow?->contact_number ? $roster->fellow->name.' · Phone' : null,
            $roster->replacementFellow?->email ? $roster->replacementFellow->name.' · Email' : null,
            $roster->replacementFellow?->contact_number ? $roster->replacementFellow->name.' · Phone' : null,
            $roster->emergency_hotline ? 'Duty hotline' : null,
        ])->filter()->unique();

        return $channels->isNotEmpty()
            ? $channels->implode(' · ')
            : 'Contact KTR College Office';
    }

    private function containsDate(FellowDutyRoster $roster, CarbonImmutable $date): bool
    {
        return $roster->week_start_date
            && $roster->week_end_date
            && $date->betweenIncluded($roster->week_start_date, $roster->week_end_date);
    }
}
