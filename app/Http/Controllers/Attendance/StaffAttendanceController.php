<?php
namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\ActivityApplication;
use App\Models\MeritType;
use App\Models\ProgrammeAttendance;
use App\Models\StudentMeritAllocation;
use App\Models\User;
use App\Services\MeritAllocationService;
use Illuminate\Contracts\Encryption\DecryptException;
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

    public function index(Request $request): Response
    {
        $programmes = ActivityApplication::query()->whereHas('attendances')
            ->withCount(['attendances', 'attendances as confirmed_count' => fn ($q) => $q->where('status','confirmed')])
            ->orderByDesc('start_at')->get();
        $selected = (int) $request->query('programme', $programmes->first()?->id);
        if (!$programmes->contains('id', $selected)) $selected = (int) $programmes->first()?->id;
        $attendances = $selected ? ProgrammeAttendance::where('activity_application_id', $selected)
            ->orderBy('student_name')->get() : collect();
        $matrics = $attendances->pluck('matric_number')->all();
        $identities = User::where('role','student')->whereIn('matric_number',$matrics)->get()->keyBy('matric_number');
        $meritTypes = MeritType::whereIn('code',['MERAH','BIRU'])->get()->keyBy('code');
        $rows = $attendances->map(function ($a) use ($identities, $meritTypes) {
            $code = $a->role === 'PARTICIPANT' ? 'MERAH' : 'BIRU';
            $merit = $meritTypes->get($code);
            $identity = $identities->get($a->matric_number);
            return [
                'id' => $a->id, 'student' => $a->student_name, 'matric' => $a->matric_number,
                'role' => $a->role, 'attendance' => $a->status,
                'merit_type' => $merit?->name ?? 'Not configured',
                'assigned_points' => $merit?->points,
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
        return back()->with('notice','Attendance window saved.');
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

    private function verifyToken(string $token): array
    {
        try { $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR); }
        catch (\Throwable $e) { throw ValidationException::withMessages(['token'=>'Invalid QR pass.']); }
        if (($payload['v'] ?? null) !== 1 || !is_int($payload['attendance'] ?? null) || !is_int($payload['user'] ?? null) ||
            !is_int($payload['issued'] ?? null) || ($payload['issued'] > now()->timestamp + 3) ||
            (now()->timestamp - $payload['issued'] > 35)) {
            throw ValidationException::withMessages(['token'=>'This QR pass has expired or is invalid.']);
        }
        $attendance = ProgrammeAttendance::with('activityApplication')->findOrFail($payload['attendance']);
        $user = User::findOrFail($payload['user']);
        if ($user->role !== 'student' || !$user->matric_number || $attendance->matric_number !== $user->matric_number) {
            throw ValidationException::withMessages(['token'=>'The QR pass does not belong to the registered student.']);
        }
        $programme = $attendance->activityApplication;
        if (!$programme || !$programme->attendance_starts_at || !$programme->attendance_ends_at ||
            !now()->betweenIncluded($programme->attendance_starts_at,$programme->attendance_ends_at)) {
            throw ValidationException::withMessages(['token'=>'Outside this programme attendance window.']);
        }
        return [$attendance, $user];
    }

    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate(['token'=>['required','string','max:6000']]);
        [$attendance,$student] = $this->verifyToken($data['token']);
        return response()->json([
            'attendance_id'=>$attendance->id,
            'student_name'=>$attendance->student_name,
            'matric_number'=>$attendance->matric_number,
            'role'=>$attendance->role,
            'programme'=>$attendance->activityApplication->activity_name,
            'attendance'=>$attendance->status,
            'photo_url'=>$student->student_photo_path ? route('staff.attendance.photo',$student->id) : null,
            // QR lifetime stays 35 seconds. Staff get a short-lived confirmation
            // token after scanning so they have time to physically check the photo.
            'confirmation_token'=>Crypt::encryptString(json_encode([
                'v'=>1,'attendance'=>$attendance->id,'user'=>$student->id,
                'staff'=>$request->user()->id,'scanned_at'=>now()->timestamp,
            ], JSON_THROW_ON_ERROR)),
        ])->header('Cache-Control','no-store');
    }

    public function confirm(Request $request, MeritAllocationService $merits): JsonResponse
    {
        $data = $request->validate(['token'=>['required','string','max:6000']]);
        try { $proof = json_decode(Crypt::decryptString($data['token']), true, 512, JSON_THROW_ON_ERROR); }
        catch (\Throwable $e) { throw ValidationException::withMessages(['token'=>'Invalid staff verification token.']); }
        if (($proof['v'] ?? null) !== 1 || !is_int($proof['attendance'] ?? null) ||
            !is_int($proof['user'] ?? null) || ($proof['staff'] ?? null) !== $request->user()->id ||
            !is_int($proof['scanned_at'] ?? null) || $proof['scanned_at'] > now()->timestamp + 3 ||
            now()->timestamp - $proof['scanned_at'] > 120) {
            throw ValidationException::withMessages(['token'=>'The staff verification expired. Scan the student QR again.']);
        }
        $attendance = ProgrammeAttendance::findOrFail($proof['attendance']);
        $student = User::findOrFail($proof['user']);
        if ($student->role !== 'student' || !$student->matric_number || $student->matric_number !== $attendance->matric_number) {
            throw ValidationException::withMessages(['token'=>'Student verification mismatch.']);
        }
        if (!$student->student_photo_path || !Storage::disk('local')->exists($student->student_photo_path)) {
            throw ValidationException::withMessages(['attendance'=>'Student has no registered photograph; identity cannot be verified.']);
        }
        $allocation = DB::transaction(function () use ($attendance,$merits,$request) {
            $locked = ProgrammeAttendance::whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'confirmed') {
                return StudentMeritAllocation::where('attendance_id',$locked->id)->firstOrFail();
            }
            if ($locked->status !== 'pending') throw ValidationException::withMessages(['attendance'=>'Attendance cannot be confirmed from this status.']);
            $locked->forceFill(['status'=>'confirmed','confirmed_at'=>now(),'verified_by'=>$request->user()->id])->save();
            return $merits->awardForConfirmedAttendance($locked);
        });
        return response()->json(['success'=>true,'merit_type'=>$allocation->meritType?->name,'points_awarded'=>$allocation->points_awarded]);
    }
}
