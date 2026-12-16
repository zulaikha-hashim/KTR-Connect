<?php

namespace App\Http\Controllers\Student\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAcademicSession;
use App\Models\HostelReservation;
use App\Models\HostelStudentProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyRoomController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isDemoPreview = $user === null;

        if ($isDemoPreview) {
            abort_unless(
                app()->environment('local')
                && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
                && in_array($request->getHost(), ['127.0.0.1', 'localhost', '::1', '[::1]'], true),
                403
            );
        }

        if (!$isDemoPreview) {
            abort_unless($user->role === 'student', 403);
        }

        $validated = $request->validate([
            'session' => ['nullable', 'integer', 'exists:hostel_academic_sessions,id'],
        ]);

        $sessions = HostelAcademicSession::query()
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get(['id', 'name']);

        $session = isset($validated['session'])
            ? $sessions->firstWhere('id', (int) $validated['session'])
            : $sessions->first();

        $userId = $user?->getAuthIdentifier() ?? HostelStudentProfile::query()
            ->where('source', 'mock_utmdigital')
            ->where('matric_number', 'SIM9001')
            ->value('user_id');

        $placement = HostelReservation::query()
            ->where('user_id', $userId)
            ->where('hostel_academic_session_id', $session?->id)
            ->where('status', 'confirmed')
            ->with('bed.room.block')
            ->first();

        $assignment = null;

        if ($placement !== null) {
            $room = $placement->bed->room;
            $amenities = is_array($room->amenities)
                ? array_values(array_filter($room->amenities, 'is_string'))
                : [];

            $roommates = HostelReservation::query()
                ->where('hostel_academic_session_id', $session->id)
                ->where('status', 'confirmed')
                ->where('user_id', '!=', $userId)
                ->whereHas('bed', fn ($bed) => $bed->where('hostel_room_id', $room->id))
                ->when($isDemoPreview, fn ($query) => $query->whereHas(
                    'student.hostelStudentProfile',
                    fn ($profile) => $profile->where('source', 'mock_utmdigital')
                ))
                ->with([
                    'bed:id,label',
                    'student:id,name',
                    'student.hostelStudentProfile:id,user_id,matric_number,faculty',
                ])
                ->get()
                ->map(fn (HostelReservation $resident) => [
                    'bed' => $resident->bed->label,
                    'name' => $resident->student->name,
                    'matricNumber' => $resident->student->hostelStudentProfile?->matric_number,
                    'faculty' => $resident->student->hostelStudentProfile?->faculty,
                ]);

            $assignment = [
                'block' => $room->block->name,
                'roomNumber' => $room->room_number,
                'bed' => $placement->bed->label,
                'floor' => $room->floor_level,
                'wing' => $room->wing,
                'reference' => $placement->reference,
                'floorArea' => $room->floor_area_sqm,
                'ceilingHeight' => $room->ceiling_height_m,
                'amenities' => $amenities,
                'roommates' => $roommates,
            ];
        }

        return Inertia::render('Hostel/MyRoom', [
            'isDemoPreview' => $isDemoPreview,
            'studentName' => $user?->name ?? 'Demo Student',
            'sessions' => $sessions,
            'selectedSession' => $session,
            'assignment' => $assignment,
        ]);
    }
}