<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use App\Support\StudentDutyRosterData;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FellowDutyManagementController extends Controller
{
    private const AVAILABILITY_STATUSES = ['Available', 'Unavailable', 'On Standby'];

    public function index(Request $request, StudentDutyRosterData $dutyRosterData)
    {
        $sessions = AcademicSession::query()
            ->orderByDesc('name')
            ->get(['id', 'name', 'is_current']);
        $currentSession = $sessions->firstWhere('is_current', true);
        $selectedSession = $sessions->firstWhere(
            'id',
            (int) $request->query('session', $currentSession?->id),
        );

        $assignments = $selectedSession
            ? $this->assignmentsForSession($selectedSession)
            : collect();

        $fellowOptions = $selectedSession
            ? $this->eligiblePersonnel($selectedSession->id, false)
            : collect();
        $standbyOptions = $selectedSession
            ? $this->eligiblePersonnel($selectedSession->id, true)
            : collect();
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $currentWeekRoster = $assignments->first(
            fn (FellowDutyRoster $assignment) => $assignment->week_start_date
                && $assignment->week_end_date
                && $today->betweenIncluded($assignment->week_start_date, $assignment->week_end_date),
        );
        $currentAssignment = $selectedSession
            ? $dutyRosterData->assignmentForSession($selectedSession, $today)
            : null;
        $currentAcademicWeek = $currentWeekRoster?->academic_week
            ?? $this->inferCurrentAcademicWeek($assignments, $today);
        $assignedWeekNumbers = $assignments
            ->pluck('academic_week')
            ->filter()
            ->map(fn ($week) => (int) $week)
            ->unique()
            ->sort()
            ->values();
        $latestAcademicWeek = $assignedWeekNumbers->max();
        $unassignedWeekNumbers = $latestAcademicWeek
            ? collect(range(1, (int) $latestAcademicWeek))
                ->diff($assignedWeekNumbers)
                ->values()
            : collect();
        $rosterWeeks = $latestAcademicWeek
            ? collect(range(1, (int) $latestAcademicWeek))
                ->map(function (int $week) use ($assignments, $today, $currentAcademicWeek) {
                    $assignment = $assignments->firstWhere('academic_week', $week);

                    if (! $assignment) {
                        return [
                            'id' => null,
                            'academic_week' => $week,
                            'duty_period' => 'Unassigned',
                            'week_start_date' => null,
                            'week_end_date' => null,
                            'fellow' => null,
                            'replacement_fellow' => null,
                            'primary_status' => null,
                            'replacement_status' => null,
                            'assigned_blocks' => null,
                            'status' => 'Unassigned',
                            'is_assigned' => false,
                            'is_current' => $week === $currentAcademicWeek,
                        ];
                    }

                    $status = $this->scheduleStatus($assignment, $today);

                    return [
                        ...$this->formatAssignment($assignment),
                        'status' => $status,
                        'is_assigned' => true,
                        'is_current' => $status === 'Current',
                    ];
                })
            : collect();

        return Inertia::render('Admin/FellowDutyManagement', [
            'adminName' => $request->user()->name,
            'sessions' => $sessions,
            'selectedSessionId' => $selectedSession?->id,
            'fellows' => $fellowOptions->map(fn (PicDirectory $person) => $this->formatPerson($person)),
            'standbyPersonnel' => $standbyOptions->map(fn (PicDirectory $person) => $this->formatPerson($person)),
            'assignments' => $assignments->map(fn (FellowDutyRoster $assignment) => $this->formatAssignment($assignment)),
            'currentAssignment' => $currentAssignment,
            'currentAssignmentId' => $currentWeekRoster?->id,
            'currentAcademicWeek' => $currentAcademicWeek,
            'rosterWeeks' => $rosterWeeks,
            'statistics' => $selectedSession ? [
                'total_fellows_assigned' => $fellowOptions->count(),
                'currently_available_fellows' => $currentWeekRoster
                    ? $this->currentlyAvailableFellows($currentWeekRoster)
                    : null,
                'assigned_academic_weeks' => $assignedWeekNumbers->count(),
                'unassigned_academic_weeks' => $latestAcademicWeek
                    ? $unassignedWeekNumbers->count()
                    : null,
                'latest_academic_week' => $latestAcademicWeek,
            ] : null,
            'successMessage' => session('success'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateAssignment($request);
        $session = AcademicSession::findOrFail($validated['academic_session_id']);
        $this->validateEligiblePersonnel($validated, $session);
        $this->validateNoConflicts($validated, $session);

        try {
            $assignment = DB::transaction(function () use ($validated, $session) {
                $assignment = FellowDutyRoster::create($this->assignmentAttributes($validated, $session));
                $this->syncStandbyPersonnel($assignment, $validated['standby_assignments'] ?? []);

                return $assignment;
            });
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'fellow_roster_session_week_unique')) {
                throw ValidationException::withMessages([
                    'academic_week' => 'A duty assignment already exists for this session and academic week.',
                ]);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.fellow-duty.index', ['session' => $session->id])
            ->with('success', 'Fellow duty assignment added.');
    }

    public function update(Request $request, FellowDutyRoster $fellowDutyRoster)
    {
        $validated = $this->validateAssignment($request, $fellowDutyRoster);
        $session = AcademicSession::findOrFail($validated['academic_session_id']);
        $this->validateEligiblePersonnel($validated, $session);
        $this->validateNoConflicts($validated, $session, $fellowDutyRoster);

        try {
            DB::transaction(function () use ($validated, $session, $fellowDutyRoster) {
                $fellowDutyRoster->update($this->assignmentAttributes($validated, $session));
                $this->syncStandbyPersonnel($fellowDutyRoster, $validated['standby_assignments'] ?? []);
            });
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'fellow_roster_session_week_unique')) {
                throw ValidationException::withMessages([
                    'academic_week' => 'A duty assignment already exists for this session and academic week.',
                ]);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.fellow-duty.index', ['session' => $session->id])
            ->with('success', 'Fellow duty assignment updated.');
    }

    public function destroy(FellowDutyRoster $fellowDutyRoster)
    {
        $sessionId = $fellowDutyRoster->academic_session_id;
        $fellowDutyRoster->delete();

        return redirect()
            ->route('admin.fellow-duty.index', $sessionId ? ['session' => $sessionId] : [])
            ->with('success', 'Fellow duty assignment deleted.');
    }

    private function validateAssignment(Request $request, ?FellowDutyRoster $assignment = null): array
    {
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')],
            'academic_week' => ['required', 'integer', 'between:1,52'],
            'duty_period' => ['required', 'string', 'max:100'],
            'week_start_date' => ['required', 'date_format:Y-m-d'],
            'week_end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:week_start_date'],
            'fellow_id' => ['required', 'integer', Rule::exists('pic_directory', 'id')],
            'replacement_fellow_id' => ['nullable', 'integer', Rule::exists('pic_directory', 'id')],
            'primary_status' => ['required', Rule::in(self::AVAILABILITY_STATUSES)],
            'replacement_status' => ['required', Rule::in(self::AVAILABILITY_STATUSES)],
            'standby_assignments' => ['nullable', 'array', 'max:10'],
            'standby_assignments.*.pic_directory_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('pic_directory', 'id'),
            ],
            'standby_assignments.*.status' => ['required', Rule::in(self::AVAILABILITY_STATUSES)],
            'assigned_zone' => ['nullable', 'string', 'max:150'],
            'assigned_blocks' => ['required', 'string', 'max:255'],
            'duty_office_location' => ['required', 'string', 'max:255'],
            'consultation_hours' => ['required', 'string', 'max:150'],
            'emergency_hotline' => ['nullable', 'string', 'max:30'],
            'show_contact_details' => ['required', 'boolean'],
        ]);

        $start = \Illuminate\Support\Carbon::parse($validated['week_start_date'], config('app.timezone'))->startOfDay();
        $end = \Illuminate\Support\Carbon::parse($validated['week_end_date'], config('app.timezone'))->startOfDay();

        if ((int) $start->diffInDays($end) !== 6) {
            throw ValidationException::withMessages([
                'week_end_date' => 'A duty period must cover exactly one seven-day academic week.',
            ]);
        }

        return $validated;
    }

    private function validateEligiblePersonnel(array $validated, AcademicSession $session): void
    {
        $primaryId = (int) $validated['fellow_id'];
        $replacementId = isset($validated['replacement_fellow_id'])
            ? (int) $validated['replacement_fellow_id']
            : null;
        $standbyAssignments = $validated['standby_assignments'] ?? [];
        $standbyIds = collect($standbyAssignments)
            ->pluck('pic_directory_id')
            ->map(fn ($id) => (int) $id);

        if ($replacementId !== null && $replacementId === $primaryId) {
            throw ValidationException::withMessages([
                'replacement_fellow_id' => 'The primary and replacement Fellow must be different people.',
            ]);
        }

        $allIds = collect([$primaryId, $replacementId])
            ->filter()
            ->merge($standbyIds);

        if ($allIds->count() !== $allIds->unique()->count()) {
            throw ValidationException::withMessages([
                'standby_assignments' => 'Assign each person to only one duty role in this week.',
            ]);
        }

        $people = PicDirectory::query()
            ->whereIn('id', $allIds)
            ->whereHas('academicSessions', fn ($query) => $query->whereKey($session->id))
            ->get(['id', 'role'])
            ->keyBy('id');

        if (! $people->has($primaryId) || ! $this->isFellowRole($people->get($primaryId)?->role)) {
            throw ValidationException::withMessages([
                'fellow_id' => 'Choose a Fellow assigned to this academic session.',
            ]);
        }

        if ($replacementId !== null
            && (! $people->has($replacementId) || ! $this->isFellowRole($people->get($replacementId)?->role))) {
            throw ValidationException::withMessages([
                'replacement_fellow_id' => 'Choose a Fellow assigned to this academic session.',
            ]);
        }

        foreach ($standbyIds as $standbyId) {
            if (! $people->has($standbyId) || ! $this->isStandbyRole($people->get($standbyId)?->role)) {
                throw ValidationException::withMessages([
                    'standby_assignments' => 'Standby personnel must be a Fellow, Staff member, Head Fellow, or Principal assigned to this academic session.',
                ]);
            }
        }
    }

    private function validateNoConflicts(
        array $validated,
        AcademicSession $session,
        ?FellowDutyRoster $assignment = null,
    ): void {
        $start = $validated['week_start_date'];
        $end = $validated['week_end_date'];
        $sessionConflict = FellowDutyRoster::query()
            ->whereKeyNot($assignment?->id)
            ->whereDate('week_start_date', '<=', $end)
            ->whereDate('week_end_date', '>=', $start)
            ->where(function ($query) use ($session) {
                $query->where('academic_session_id', $session->id)
                    ->orWhere('semester_label', 'like', '%'.$session->name.'%');
            })
            ->exists();

        if ($sessionConflict) {
            throw ValidationException::withMessages([
                'week_start_date' => 'This duty period overlaps another assignment in the selected academic session.',
            ]);
        }

        $personIds = collect([
            $validated['fellow_id'],
            $validated['replacement_fellow_id'] ?? null,
            ...collect($validated['standby_assignments'] ?? [])->pluck('pic_directory_id')->all(),
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values();

        if ($personIds->isEmpty()) {
            return;
        }

        $personConflict = FellowDutyRoster::query()
            ->whereKeyNot($assignment?->id)
            ->whereDate('week_start_date', '<=', $end)
            ->whereDate('week_end_date', '>=', $start)
            ->where(function ($query) use ($personIds) {
                $query->whereIn('fellow_id', $personIds)
                    ->orWhereIn('replacement_fellow_id', $personIds)
                    ->orWhereHas('standbyFellows', fn ($standbys) => $standbys->whereIn('pic_directory.id', $personIds));
            })
            ->exists();

        if ($personConflict) {
            throw ValidationException::withMessages([
                'fellow_id' => 'One or more selected personnel already have an overlapping duty assignment.',
            ]);
        }
    }

    private function assignmentAttributes(array $validated, AcademicSession $session): array
    {
        return [
            'academic_session_id' => $session->id,
            'semester_label' => $session->name,
            'academic_week' => $validated['academic_week'],
            'duty_period' => $validated['duty_period'],
            'week_start_date' => $validated['week_start_date'],
            'week_end_date' => $validated['week_end_date'],
            'fellow_id' => $validated['fellow_id'],
            'replacement_fellow_id' => $validated['replacement_fellow_id'] ?? null,
            'primary_status' => $validated['primary_status'],
            'replacement_status' => $validated['replacement_status'],
            'assigned_zone' => $validated['assigned_zone'] ?? '',
            'assigned_blocks' => $validated['assigned_blocks'],
            'duty_office_location' => $validated['duty_office_location'],
            'consultation_hours' => $validated['consultation_hours'],
            'emergency_hotline' => $validated['emergency_hotline'] ?? null,
            'show_contact_details' => $validated['show_contact_details'],
        ];
    }

    private function syncStandbyPersonnel(FellowDutyRoster $assignment, array $standbyAssignments): void
    {
        $standbys = collect($standbyAssignments)->mapWithKeys(
            fn (array $standby) => [
                (int) $standby['pic_directory_id'] => ['status' => $standby['status']],
            ],
        );

        $assignment->standbyFellows()->sync($standbys->all());
    }

    private function assignmentsForSession(AcademicSession $session): Collection
    {
        return FellowDutyRoster::query()
            ->with(['fellow', 'replacementFellow', 'standbyFellows'])
            ->where(function ($query) use ($session) {
                $query->where('academic_session_id', $session->id)
                    ->orWhere('semester_label', 'like', '%'.$session->name.'%');
            })
            ->orderBy('academic_week')
            ->get();
    }

    private function currentlyAvailableFellows(FellowDutyRoster $assignment): int
    {
        $availableIds = collect();
        $availableStatuses = ['Available', 'On Standby'];

        if ($assignment->fellow_id
            && $this->isFellowRole($assignment->fellow?->role)
            && in_array($assignment->primary_status, $availableStatuses, true)) {
            $availableIds->push($assignment->fellow_id);
        }

        if ($assignment->replacement_fellow_id
            && $this->isFellowRole($assignment->replacementFellow?->role)
            && in_array($assignment->replacement_status, $availableStatuses, true)) {
            $availableIds->push($assignment->replacement_fellow_id);
        }

        foreach ($assignment->standbyFellows as $person) {
            if ($this->isFellowRole($person->role)
                && in_array($person->pivot->status, $availableStatuses, true)) {
                $availableIds->push($person->id);
            }
        }

        return $availableIds->unique()->count();
    }

    private function scheduleStatus(
        FellowDutyRoster $assignment,
        CarbonImmutable $today,
    ): string {
        if ($today->betweenIncluded($assignment->week_start_date, $assignment->week_end_date)) {
            return 'Current';
        }

        return $today->greaterThan($assignment->week_end_date)
            ? 'Completed'
            : 'Upcoming';
    }

    private function inferCurrentAcademicWeek(
        Collection $assignments,
        CarbonImmutable $today,
    ): ?int {
        if ($assignments->isEmpty()
            || $assignments->contains(fn (FellowDutyRoster $assignment) => ! $assignment->week_start_date || ! $assignment->week_end_date)) {
            return null;
        }

        $ordered = $assignments->sortBy('academic_week')->values();
        $first = $ordered->first();
        $firstWeek = (int) $first->academic_week;
        $anchorDate = CarbonImmutable::parse(
            $first->week_start_date->toDateString(),
            config('app.timezone'),
        )->subDays(($firstWeek - 1) * 7);

        foreach ($ordered as $assignment) {
            $expectedStart = $anchorDate
                ->addDays(((int) $assignment->academic_week - 1) * 7)
                ->toDateString();

            if ($assignment->week_start_date->toDateString() !== $expectedStart) {
                return null;
            }
        }

        $lastScheduledAssignment = $ordered->last();
        if ($today->lt($first->week_start_date) || $today->gt($lastScheduledAssignment->week_end_date)) {
            return null;
        }

        $latestAcademicWeek = (int) $ordered->max('academic_week');
        $lastKnownDate = $anchorDate->addDays(($latestAcademicWeek * 7) - 1);

        if ($today->lt($anchorDate) || $today->gt($lastKnownDate)) {
            return null;
        }

        return (int) floor(((int) $anchorDate->diffInDays($today)) / 7) + 1;
    }

    private function eligiblePersonnel(int $sessionId, bool $includePrincipals): Collection
    {
        return PicDirectory::query()
            ->whereHas('academicSessions', fn ($query) => $query->whereKey($sessionId))
            ->where(function ($query) use ($includePrincipals) {
                $query->whereRaw('LOWER(role) LIKE ?', ['%felo%'])
                    ->orWhereRaw('LOWER(role) LIKE ?', ['%fellow%']);

                if ($includePrincipals) {
                    $query->orWhereRaw('LOWER(role) LIKE ?', ['%staff%'])
                        ->orWhereRaw('LOWER(role) LIKE ?', ['%principal%'])
                        ->orWhereRaw('LOWER(role) LIKE ?', ['%head%']);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function formatPerson(PicDirectory $person): array
    {
        return [
            'id' => $person->id,
            'name' => $person->name,
            'role' => $person->role,
            'email' => $person->email,
            'contact_number' => $person->contact_number,
            'photo_url' => $person->photo_path
                ? Storage::disk('public')->url($person->photo_path)
                : null,
        ];
    }

    private function formatAssignment(FellowDutyRoster $assignment): array
    {
        return [
            'id' => $assignment->id,
            'academic_session_id' => $assignment->academic_session_id,
            'academic_week' => $assignment->academic_week,
            'duty_period' => $assignment->duty_period,
            'week_start_date' => $assignment->week_start_date?->toDateString(),
            'week_end_date' => $assignment->week_end_date?->toDateString(),
            'fellow' => $this->formatPerson($assignment->fellow),
            'fellow_id' => $assignment->fellow_id,
            'replacement_fellow' => $assignment->replacement_fellow_id
                ? $this->formatPerson($assignment->replacementFellow)
                : null,
            'replacement_fellow_id' => $assignment->replacement_fellow_id,
            'primary_status' => $assignment->primary_status,
            'replacement_status' => $assignment->replacement_status,
            'standby_assignments' => $assignment->standbyFellows
                ->map(fn (PicDirectory $person) => [
                    ...$this->formatPerson($person),
                    'status' => $person->pivot->status,
                ])
                ->values(),
            'assigned_zone' => $assignment->assigned_zone,
            'assigned_blocks' => $assignment->assigned_blocks,
            'duty_office_location' => $assignment->duty_office_location,
            'consultation_hours' => $assignment->consultation_hours,
            'emergency_hotline' => $assignment->emergency_hotline,
            'show_contact_details' => $assignment->show_contact_details,
        ];
    }

    private function isFellowRole(?string $role): bool
    {
        $role = Str::lower($role ?? '');

        return str_contains($role, 'felo') || str_contains($role, 'fellow');
    }

    private function isStandbyRole(?string $role): bool
    {
        $role = Str::lower($role ?? '');

        return $this->isFellowRole($role)
            || str_contains($role, 'staff')
            || str_contains($role, 'principal')
            || str_contains($role, 'head');
    }
}
