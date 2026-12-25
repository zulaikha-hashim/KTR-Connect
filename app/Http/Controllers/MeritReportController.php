<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ActivityApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MeritReportController extends Controller
{
    
    private function facultyAcronym(?string $faculty): string
    {
        $faculty = trim($faculty ?? '');

        if ($faculty === '') {
            return '-';
        }

        // Extract acronym from names such as
        // Faculty of Computing (FC).
        if (preg_match('/\(([A-Za-z0-9]+)\)\s*$/', $faculty, $matches)) {
            return strtoupper($matches[1]);
        }

        // Handle full faculty names without brackets.
        $facultyMap = [
            'faculty of computing' => 'FC',
            'faculty of electrical engineering' => 'FKE',
            'faculty of mechanical engineering' => 'FKM',
            'faculty of civil engineering' => 'FKA',
            'faculty of chemical and energy engineering' => 'FKT',
            'faculty of built environment and surveying' => 'FABU',
            'faculty of science' => 'FS',
            'faculty of management' => 'FM',
            'faculty of educational sciences and technology' => 'FEST',
            'faculty of artificial intelligence' => 'FAI',
            'faculty of social sciences and humanities' => 'FSSH',
            'malaysia-japan international institute of technology' => 'MJIIT',
            'razak faculty of technology and informatics' => 'FTIR',
        ];

        return $facultyMap[mb_strtolower($faculty)]
            ?? strtoupper($faculty);
    }
    
    private function reportData(Request $request): array
    {
        $validated = $request->validate([
            'session' => 'nullable|integer|exists:academic_sessions,id',
            'activity' => 'nullable|integer|exists:activity_applications,id',
            'search' => 'nullable|string|max:255',
            'sort' => 'nullable|in:highest,lowest,name',
        ]);

        // Finalize expired attendance windows.
        StaffAttendanceController::finalize();

        $sessions = AcademicSession::orderByDesc('name')
            ->get(['id', 'name', 'is_current']);

        $sessionId = (int) ($validated['session']
            ?? $sessions->firstWhere('is_current', true)?->id
            ?? $sessions->first()?->id
            ?? 0);

        $activityId = (int) ($validated['activity'] ?? 0);
        $search = trim($validated['search'] ?? '');
        $sort = $validated['sort'] ?? 'highest';

        $session = $sessions->firstWhere('id', $sessionId);

        $activities = ActivityApplication::query()
            ->where('status', 'approved');

        if ($session && preg_match(
            '/\b(\d{4})\s*[\/-]\s*(\d{4})\b/',
            $session->name,
            $year
        )) {
            $activities->where(
                'academic_year',
                $year[1].'/'.$year[2]
            );

            if (preg_match(
                '/\b(?:semester|sem)\s*[:\-]?\s*([12])\b/i',
                $session->name,
                $semester
            )) {
                $activities->where('semester', (int) $semester[1]);
            }
        } else {
            $activities->whereRaw('1 = 0');
        }

        $activities = $activities
            ->orderByDesc('start_at')
            ->get(['id', 'activity_name']);

        if (!$activities->contains('id', $activityId)) {
            $activityId = 0;
        }

        $records = collect();

        foreach ([
            'student_participations',
            'student_committee_positions'
        ] as $table) {

            $query = DB::table($table)
                ->where('academic_session_id', $sessionId)
                ->whereIn(
                    'activity_application_id',
                    $activities->pluck('id')
                );

            if ($activityId) {
                $query->where(
                    'activity_application_id',
                    $activityId
                );
            }

            $rows = $query->get()->map(function ($row) use ($table) {
                return [
                    'matric_number' => strtoupper(
                        trim($row->matric_number)
                    ),
                    'student_name' => $row->student_name,
                    'faculty' => $this->facultyAcronym($row->faculty),
                    'activity_id' => $row->activity_application_id,
                    'activity_name' => $row->activity_name,
                    'activity_date' => $row->activity_date,
                    'role' => $table === 'student_committee_positions'
                        ? $row->position
                        : 'Participant',
                    'assigned_points' => (int) $row->assigned_points,
                    'merit_biru' => (int) $row->awarded_merit_biru,
                    'merit_merah' => (int) $row->awarded_merit_merah,
                    'awarded_points' => (int) $row->awarded_points,
                ];
            });

            $records = $records->concat($rows);
        }

        $students = $records
            ->filter(fn ($row) => $row['matric_number'] !== '')
            ->groupBy('matric_number')
            ->map(function ($rows) {

                $first = $rows->first();

                $assigned = $rows->sum('assigned_points');
                $awarded = $rows->sum('awarded_points');

                return [
                    'matric_number' => $first['matric_number'],
                    'student_name' => $first['student_name'],
                    'faculty' => $first['faculty'],

                    'activity_count' => $rows
                        ->pluck('activity_id')
                        ->unique()
                        ->count(),

                    'assigned_points' => $assigned,
                    'merit_biru' => $rows->sum('merit_biru'),
                    'merit_merah' => $rows->sum('merit_merah'),
                    'awarded_points' => $awarded,
                    'total_points' => $assigned + $awarded,

                    'activities' => $rows
                        ->sortByDesc('activity_date')
                        ->values()
                        ->all(),
                ];
            })
            ->values();

        if ($search !== '') {
            $students = $students->filter(function ($student) use ($search) {
                return mb_stripos(
                    $student['student_name'],
                    $search
                ) !== false || mb_stripos(
                    $student['matric_number'],
                    $search
                ) !== false;
            });
        }

        $students = match ($sort) {
            'lowest' => $students->sortBy('total_points'),
            'name' => $students->sortBy('student_name', SORT_NATURAL | SORT_FLAG_CASE),
            default => $students->sortByDesc('total_points'),
        };

        $students = $students->values();

        return [
            'sessions' => $sessions,
            'activities' => $activities,
            'students' => $students,

            'selectedSession' => $sessionId ?: null,
            'selectedActivity' => $activityId ?: null,

            'sessionName' => $session?->name ?? 'No session selected',

            'activityName' => $activities
                ->firstWhere('id', $activityId)?->activity_name
                ?? 'All Activities',

            'search' => $search,
            'sort' => $sort,

            'summary' => [
                'total_students' => $students->count(),

                'total_activities' => $students
                    ->pluck('activities')
                    ->flatten(1)
                    ->pluck('activity_id')
                    ->unique()
                    ->count(),

                'total_biru' => $students->sum('merit_biru'),
                'total_merah' => $students->sum('merit_merah'),
                'total_assigned' => $students->sum('assigned_points'),
                'total_points' => $students->sum('total_points'),
            ],
        ];
    }

    public function index(Request $request)
    {
        return Inertia::render(
            'Staff/MeritReport',
            $this->reportData($request)
        );
    }

    public function export(Request $request)
    {
        $data = $this->reportData($request);

        $validated = $request->validate([
            'matric' => 'nullable|string|max:40',
        ]);

        if (!empty($validated['matric'])) {
            $data['students'] = $data['students']
                ->where(
                    'matric_number',
                    strtoupper(trim($validated['matric']))
                )
                ->values();

            abort_if($data['students']->isEmpty(), 404);
        }

        $data['isIndividual'] = !empty($validated['matric']);
        $data['generatedAt'] = now()
            ->setTimezone('Asia/Kuala_Lumpur')
            ->format('d M Y, h:i A');

        $data['generatedBy'] = $request->user()->name;

        return Pdf::loadView('reports.merit-report', $data)
            ->setPaper('a4', 'portrait')
            ->download(
                'KTR-Merit-Report-'.now()->format('Ymd-His').'.pdf'
            );
    }
}