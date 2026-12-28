<?php

namespace App\Http\Controllers;

use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\PicDirectory;
use App\Models\User;
use App\Support\StudentDutyRosterData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class StudentOrganizationChartController extends Controller
{
    public function dashboard(Request $request, StudentDutyRosterData $rosterData)
    {
        $user = $request->user();
        $participations = $this->studentParticipations($user);
        $currentDuty = $rosterData->currentAssignment();
        $orgMembers = $this->organizationMembers();
        $staffAvailability = $this->staffAvailability($orgMembers, $currentDuty);
        $activities = ActivityApplication::query()
            ->where('status', 'approved')
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->get([
                'id',
                'activity_name',
                'organization',
                'start_at',
                'venue',
                'merit_tier',
                'google_sheet_url',
            ]);

        return Inertia::render('Student/Dashboard', [
            'activities' => $activities,
            'participationActivities' => $participations
                ->map(fn (ActivityParticipation $participation) => [
                    'id' => $participation->id,
                    'activity_name' => $participation->activityApplication?->activity_name ?? 'Activity no longer available',
                    'organization' => $participation->activityApplication?->organization,
                    'start_at' => $participation->activityApplication?->start_at,
                    'venue' => $participation->activityApplication?->venue,
                    'google_sheet_url' => $participation->activityApplication?->google_sheet_url,
                    'academic_year' => $participation->academic_year,
                    'semester' => $participation->semester,
                    'participation_role' => $participation->role,
                    'merit_allocation' => $participation->merit_allocation,
                ])
                ->values(),
            'activitiesJoined' => $participations
                ->pluck('activity_application_id')
                ->filter()
                ->unique()
                ->count(),
            'totalMeritPoints' => (int) $participations->sum('merit_allocation'),
            'upcomingActivitiesCount' => $activities->count(),
            'availableFellows' => $currentDuty === null
                ? null
                : $staffAvailability
                    ->filter(fn (array $person) => $this->isFellowRole($person['position'])
                        && in_array($person['availability'], ['Available', 'On Standby'], true))
                    ->count(),
            'meritBreakdown' => $this->meritBreakdown($participations),
            'monthlyParticipation' => $this->monthlyParticipation($participations),
            'staffAvailability' => $staffAvailability,
            'orgMembers' => $orgMembers,
            'currentDuty' => $currentDuty,
            'studentName' => $user->name,
        ]);
    }

    public function index(Request $request)
    {
        return Inertia::render('Student/OrganizationChart', [
            'orgMembers' => $this->organizationMembers(),
            'studentName' => $request->user()->name,
        ]);
    }

    private function organizationMembers()
    {
        return PicDirectory::query()
            ->whereNotNull('level')
            ->orderBy('level')
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'email', 'photo_path', 'level', 'parent_id'])
            ->map(fn (PicDirectory $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'position' => $member->role,
                'email' => $member->email,
                'level' => $member->level,
                'parent_id' => $member->parent_id,
                'photo_url' => $member->photo_path
                    ? Storage::disk('public')->url($member->photo_path)
                    : null,
            ])
            ->values();
    }

    private function studentParticipations(User $user): Collection
    {
        $studentId = strtoupper(trim((string) $user->student_id));
        $email = mb_strtolower(trim($user->email));

        if ($studentId === '' && $email === '') {
            return collect();
        }

        $query = ActivityParticipation::query()
            ->with('activityApplication:id,activity_name,organization,start_at,venue,google_sheet_url')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->orderByDesc('id');

        if ($studentId !== '' && $email !== '') {
            $query->where(function ($query) use ($studentId, $email) {
                $query->whereRaw('UPPER(TRIM(student_id)) = ?', [$studentId])
                    ->orWhereRaw('LOWER(TRIM(student_email)) = ?', [$email]);
            });
        } elseif ($studentId !== '') {
            $query->whereRaw('UPPER(TRIM(student_id)) = ?', [$studentId]);
        } else {
            $query->whereRaw('LOWER(TRIM(student_email)) = ?', [$email]);
        }

        return $query->get([
            'id',
            'activity_application_id',
            'academic_year',
            'semester',
            'student_id',
            'student_email',
            'role',
            'merit_allocation',
        ]);
    }

    private function meritBreakdown(Collection $participations): array
    {
        return $participations
            ->filter(fn (ActivityParticipation $participation) => $participation->merit_allocation > 0)
            ->groupBy(fn (ActivityParticipation $participation) => sprintf(
                '%s · Semester %s',
                trim((string) $participation->academic_year) ?: 'Academic year not recorded',
                $participation->semester ?? '—',
            ))
            ->map(fn (Collection $records) => [
                'points' => (int) $records->sum('merit_allocation'),
            ])
            ->map(fn (array $record, string $label) => ['label' => $label] + $record)
            ->sortKeys()
            ->values()
            ->all();
    }

    private function monthlyParticipation(Collection $participations): array
    {
        $currentMonth = CarbonImmutable::now(config('app.timezone'))->startOfMonth();
        $monthlyCounts = $participations
            ->filter(fn (ActivityParticipation $participation) => $participation->activityApplication?->start_at)
            ->countBy(fn (ActivityParticipation $participation) => $participation->activityApplication->start_at->format('Y-m'));

        return collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($currentMonth, $monthlyCounts) {
                $month = $currentMonth->subMonths($monthsAgo);

                return [
                    'label' => $month->format('M'),
                    'month' => $month->format('Y-m'),
                    'count' => (int) $monthlyCounts->get($month->format('Y-m'), 0),
                ];
            })
            ->all();
    }

    private function staffAvailability(Collection $orgMembers, ?array $currentDuty): Collection
    {
        $dutyPeople = collect([
            $currentDuty['primary_fellow'] ?? null,
            $currentDuty['replacement_fellow'] ?? null,
        ])
            ->concat($currentDuty['standby_personnel'] ?? [])
            ->filter(fn ($person) => is_array($person) && isset($person['id']))
            ->keyBy('id');

        $staff = $orgMembers
            ->filter(fn (array $person) => $this->isCollegeStaffRole($person['position']))
            ->keyBy('id')
            ->map(fn (array $person) => [
                'id' => $person['id'],
                'name' => $person['name'],
                'position' => $person['position'],
                'photo_url' => $person['photo_url'],
                'availability' => $dutyPeople->get($person['id'])['status'] ?? null,
            ]);

        foreach ($dutyPeople as $person) {
            if (! $this->isCollegeStaffRole($person['role'])) {
                continue;
            }

            $staff->put($person['id'], [
                'id' => $person['id'],
                'name' => $person['name'],
                'position' => $person['role'],
                'photo_url' => $person['photo_url'],
                'availability' => $person['status'],
            ]);
        }

        return $staff->values();
    }

    private function isCollegeStaffRole(string $role): bool
    {
        $role = mb_strtolower($role);

        foreach (['principal', 'pengetua', 'felo', 'fellow', 'warden', 'staff', 'manager', 'pengurus'] as $term) {
            if (str_contains($role, $term)) {
                return true;
            }
        }

        return false;
    }

    private function isFellowRole(string $role): bool
    {
        $role = mb_strtolower($role);

        return str_contains($role, 'felo') || str_contains($role, 'fellow');
    }
}
