<?php
namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\ProgrammeAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudentQrController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $records = $user->matric_number ? ProgrammeAttendance::query()
            ->where('matric_number', $user->matric_number)
            ->with('activityApplication:id,activity_name,start_at,attendance_starts_at,attendance_ends_at')
            ->orderByDesc('id')->get() : collect();
        return Inertia::render('Student/RegisteredProgrammes', [
            'matricNumber' => $user->matric_number,
            'registrations' => $records->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->activityApplication?->activity_name,
                'role' => $a->role,
                'status' => $a->status,
                'attendance_start' => $a->activityApplication?->attendance_starts_at?->toIso8601String(),
                'attendance_end' => $a->activityApplication?->attendance_ends_at?->toIso8601String(),
                'qr_available' => $a->status === 'pending' && $a->activityApplication?->attendance_starts_at && $a->activityApplication?->attendance_ends_at &&
                    now()->betweenIncluded($a->activityApplication->attendance_starts_at, $a->activityApplication->attendance_ends_at),
            ])->values(),
        ]);
    }

    public function token(Request $request, ProgrammeAttendance $attendance): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->matric_number && $attendance->matric_number === $user->matric_number, 403);
        abort_unless($attendance->status === 'pending', 409);
        $programme = $attendance->activityApplication;
        abort_unless($programme && $programme->attendance_starts_at && $programme->attendance_ends_at &&
            now()->betweenIncluded($programme->attendance_starts_at, $programme->attendance_ends_at), 403,
            'QR unavailable outside the attendance window.');
        $issued = now()->timestamp;
        return response()->json([
            'token' => Crypt::encryptString(json_encode([
                'v' => 1, 'attendance' => $attendance->id, 'user' => $user->id,
                'issued' => $issued, 'nonce' => bin2hex(random_bytes(10)),
            ], JSON_THROW_ON_ERROR)),
            'expires_at' => now()->addSeconds(35)->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }
}
