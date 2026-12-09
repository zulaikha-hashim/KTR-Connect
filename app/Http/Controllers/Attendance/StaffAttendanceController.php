<?php
namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\ActivityApplication;
use App\Models\MeritType;
use App\Models\ProgrammeAttendance;
use App\Models\StudentMeritAllocation;
use App\Models\User;
use App\Services\MeritAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffAttendanceController extends Controller
{
    private function configuredRole(string $role): array
    {
        $code = strtoupper($role) === 'PARTICIPANT' ? 'MERAH' : 'BIRU';
        $merit = MeritType::where('code', $code)->first();
        return ['name' => $merit?->name ?? "Not configured ({$code})", 'points' => $merit?->points, 'code' => $code];
    }

    /**
     * Close unchecked registrations after their programme's attendance window.
     * This is idempotent and deliberately never changes confirmed records.
     */
    private function syncExpiredAttendance(?ActivityApplication $programme): void
    {
        if (!$programme || !$programme->attendance_ends_at
            || now()->lessThanOrEqualTo($programme->attendance_ends_at)) {
            return;
        }

        ProgrammeAttendance::query()
            ->where('activity_application_id', $programme->id)
            ->where('status', 'pending')
            ->update(['status' => 'absent']);
    }

    public function index(Request $request): Response
    {
        // Sync any expired programmes before calculating counts for the dashboard.
        $expiredProgrammes = ActivityApplication::query()
            ->whereHas('attendances', fn ($q) => $q->where('status', 'pending'))
            ->whereNotNull('attendance_ends_at')
            ->where('attendance_ends_at', '<', now())
            ->get();
        foreach ($expiredProgrammes as $expiredProgramme) {
            $this->syncExpiredAttendance($expiredProgramme);
        }

        $programmes = ActivityApplication::query()->whereHas('attendances')
            ->withCount(['attendances', 'attendances as confirmed_count' => fn ($q) => $q->where('status','confirmed')])
            ->orderByDesc('start_at')->get();
        $selected = (int) $request->query('programme', $programmes->first()?->id);
        if (!$programmes->contains('id', $selected)) $selected = (int) $programmes->first()?->id;
        $attendances = $selected ? ProgrammeAttendance::where('activity_application_id', $selected)
            ->orderBy('student_name')->get() : collect();
        $matrics = $attendances->pluck('matric_number')->all();
        $identities = User::where('role','student')->whereIn('matric_number',$matrics)->get()->keyBy('matric_number');
        // Use the actual merit ledger, not role-based potential points, for awarded amounts.
        $allocations = StudentMeritAllocation::query()
            ->whereIn('attendance_id', $attendances->pluck('id')->all())
            ->get()
            ->keyBy('attendance_id');
        $meritTypes = MeritType::whereIn('code',['MERAH','BIRU'])->get()->keyBy('code');
        $rows = $attendances->map(function ($a) use ($identities, $meritTypes, $allocations) {
            $code = $a->role === 'PARTICIPANT' ? 'MERAH' : 'BIRU';
            $merit = $meritTypes->get($code);
            $identity = $identities->get($a->matric_number);
            $allocation = $allocations->get($a->id);
            return [
                'id' => $a->id, 'student' => $a->student_name, 'matric' => $a->matric_number,
                'role' => $a->role, 'attendance' => $a->status,
                'merit_type' => $merit?->name ?? 'Not configured',
                'assigned_points' => $merit?->points, // Potential points only; never presented as earned merit.
                'awarded_points' => $a->status === 'confirmed' ? $allocation?->points_awarded : null,
                'confirmed_at' => $a->confirmed_at?->toIso8601String(),
                'verified_account' => (bool) $identity,
                'has_photo' => (bool) $identity?->student_photo_path,
            ];
        });
        return Inertia::render('Staff/LiveAttendance', [
            'programmes' => $programmes->map(fn ($p) => [
                'id' => $p->id,'name' => $p->activity_name,
                'start' => $p->attendance_starts_at?->format('Y-m-d\\TH:i'),
                'end' => $p->attendance_ends_at?->format('Y-m-d\\TH:i'),
                'registered' => $p->attendances_count,'confirmed' => $p->confirmed_count,
            ]),
            'selectedProgramme' => $selected,
            'rows' => $rows,
            'notice' => session('notice'),
        ]);
    }

    public function setWindow(Request $request, ActivityApplication $programme): RedirectResponse
    {
        abort_unless(ProgrammeAttendance::where('activity_application_id',$programme->id)->exists(), 404);
        $data = $request->validate([
            'attendance_starts_at' => ['required','date'],
            'attendance_ends_at' => ['required','date','after:attendance_starts_at'],
        ]);
        $programme->forceFill($data)->save();

        // If staff deliberately extend/reopen the window, unconfirmed absences
        // become pending again. Confirmed attendances and merit stay untouched.
        if ($programme->attendance_ends_at->isFuture()) {
            ProgrammeAttendance::query()
                ->where('activity_application_id', $programme->id)
                ->where('status', 'absent')
                ->update(['status' => 'pending']);
        } else {
            $this->syncExpiredAttendance($programme);
        }

        return back()->with('notice','Attendance window saved and attendance statuses updated.');
    }

    public function assignIdentity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_email' => ['required','email'],
            'matric_number' => ['required','regex:/^[A-Za-z0-9\\/-]+$/','max:40'],
            'photo' => ['required','image','mimes:jpg,jpeg,png,webp','max:2048'],
        ]);
        $user = User::where('email',strtolower($data['student_email']))->where('role','student')->first();
        if (!$user) throw ValidationException::withMessages(['student_email'=>'No student account with that email.']);
        $matric = strtoupper(trim($data['matric_number']));
        if (User::where('matric_number',$matric)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['matric_number'=>'This matric is already linked to another student account.']);
        }
        if (!ProgrammeAttendance::where('matric_number',$matric)->exists()) {
            throw ValidationException::withMessages(['matric_number'=>'This matric is not in the registered attendance list.']);
        }
        $path = $request->file('photo')->store('student-identity','local');
        $oldPath = $user->student_photo_path;
        $user->forceFill(['matric_number'=>$matric,'student_photo_path'=>$path])->save();
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        return back()->with('notice','Student identity and photograph linked securely.');
    }

    public function photo(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'staff' || $request->user()->role === 'admin' || $request->user()->id === $user->id, 403);
        abort_unless($user->role === 'student' && $user->student_photo_path && Storage::disk('local')->exists($user->student_photo_path),404);
        return response()->file(Storage::disk('local')->path($user->student_photo_path), ['Cache-Control'=>'private, no-store']);
    }

    /**
     * Look up an imported registration for the selected programme.
     * Lookup does not confirm attendance or award merit.
     */
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'programme_id' => ['required', 'integer', Rule::exists('activity_applications', 'id')],
            'matric_number' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\/-]+$/'],
        ]);
        $matric = strtoupper(trim($data['matric_number']));
        $attendance = ProgrammeAttendance::query()
            ->with('activityApplication')
            ->where('activity_application_id', $data['programme_id'])
            ->where('matric_number', $matric)
            ->first();

        if (!$attendance) {
            throw ValidationException::withMessages([
                'matric_number' => 'This student is not registered for the selected programme.',
            ]);
        }
        $programme = $attendance->activityApplication;
        if (!$programme) {
            throw ValidationException::withMessages(['programme_id' => 'Programme was not found.']);
        }
        $this->syncExpiredAttendance($programme);
        $attendance->refresh();

        $student = User::query()
            ->where('role', 'student')
            ->where('matric_number', $matric)
            ->first();
        $photo = $student?->student_photo_path && Storage::disk('local')->exists($student->student_photo_path);

        // This proof is tied to the exact programme, student, attendance and staff member.
        // It is short-lived and cannot be used by a different staff account.
        $proof = Crypt::encryptString(json_encode([
            'v' => 2,
            'attendance' => $attendance->id,
            'programme' => $programme->id,
            'matric' => $matric,
            'staff' => $request->user()->id,
            'looked_up_at' => now()->timestamp,
        ], JSON_THROW_ON_ERROR));

        return response()->json([
            'attendance_id' => $attendance->id,
            'student_name' => $attendance->student_name,
            'matric_number' => $matric,
            'role' => $attendance->role,
            'programme' => $programme->activity_name,
            'attendance' => $attendance->status,
            'photo_url' => $photo ? route('staff.attendance.photo', $student->id) : null,
            'has_registered_photo' => (bool) $photo,
            'confirmation_token' => $proof,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Only authenticated staff/admin may confirm attendance.
     * The staff member must physically inspect the student's university ID.
     * Attendance and merit are recorded atomically.
     */
    public function confirm(Request $request, MeritAllocationService $merits): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:6000'],
            'identity_verified' => ['required', 'accepted'],
        ]);
        try {
            $proof = json_decode(Crypt::decryptString($data['token']), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['token' => 'Invalid staff verification. Search for the student again.']);
        }
        if (($proof['v'] ?? null) !== 2
            || !is_int($proof['attendance'] ?? null)
            || !is_int($proof['programme'] ?? null)
            || !is_string($proof['matric'] ?? null)
            || ($proof['staff'] ?? null) !== $request->user()->id
            || !is_int($proof['looked_up_at'] ?? null)
            || $proof['looked_up_at'] > now()->timestamp + 3
            || now()->timestamp - $proof['looked_up_at'] > 120) {
            throw ValidationException::withMessages([
                'token' => 'Verification expired or invalid. Search for the student again.',
            ]);
        }

        $result = DB::transaction(function () use ($proof, $request, $merits) {
            $attendance = ProgrammeAttendance::query()
                ->whereKey($proof['attendance'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($attendance->activity_application_id !== $proof['programme']
                || $attendance->matric_number !== $proof['matric']) {
                throw ValidationException::withMessages(['token' => 'Student or programme mismatch.']);
            }
            $programme = ActivityApplication::findOrFail($attendance->activity_application_id);
            if (!$programme->attendance_starts_at || !$programme->attendance_ends_at
                || !now()->betweenIncluded($programme->attendance_starts_at, $programme->attendance_ends_at)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Attendance can only be confirmed during the configured attendance window.',
                ]);
            }
            if ($attendance->status === 'confirmed') {
                $existing = StudentMeritAllocation::query()->where('attendance_id', $attendance->id)->first();
                return ['already_confirmed' => true, 'allocation' => $existing];
            }
            if ($attendance->status !== 'pending') {
                throw ValidationException::withMessages(['attendance' => 'This attendance cannot be confirmed.']);
            }

            $attendance->forceFill([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'verified_by' => $request->user()->id,
            ])->save();
            $allocation = $merits->awardForConfirmedAttendance($attendance);
            return ['already_confirmed' => false, 'allocation' => $allocation];
        });

        return response()->json([
            'success' => true,
            'already_confirmed' => $result['already_confirmed'],
            'merit_type' => $result['allocation']?->meritType?->name,
            'points_awarded' => $result['allocation']?->points_awarded,
        ])->header('Cache-Control', 'no-store');
    }
}
