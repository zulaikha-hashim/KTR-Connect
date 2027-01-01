<?php

use App\Http\Controllers\ActivityApplicationController;
use App\Http\Controllers\Admin\AccountManagementController;
use App\Http\Controllers\Admin\ResidentialRecordSyncLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ChatbotInfoController;
use App\Http\Controllers\Admin\FellowDutyManagementController;
use App\Http\Controllers\StudentDutyRosterController;
use App\Http\Controllers\Admin\StudentParticipationUploadController;
use App\Http\Controllers\Admin\Hostel\HostelInventoryController;
use App\Http\Controllers\Admin\Hostel\HostelAvailabilityController;
use App\Http\Controllers\Admin\Hostel\HostelActivityHistoryController;
use App\Http\Controllers\Admin\Hostel\HostelBlockEligibilityController;
use App\Http\Controllers\Admin\Hostel\HostelPlacementController;
use App\Http\Controllers\Admin\Hostel\MockStudentSimulationController;
use App\Http\Controllers\Admin\Hostel\MockStudentAllocationController;
use App\Http\Controllers\Student\Hostel\MyRoomController;
use App\Http\Controllers\MeritReportController;

use App\Http\Controllers\PicDirectoryController;
use App\Http\Controllers\StudentOrganizationChartController;
use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\AccountStatusHistory;
use App\Models\BusSchedule;
use App\Models\ChatbotInfo;
use App\Models\ChatbotInfoLog;
use App\Models\ChatbotInfoVersion;
use App\Models\HostelBed;
use App\Models\HostelAuditLog;
use App\Models\HostelReservation;
use App\Models\HostelRoom;
use App\Models\PicDirectory;
use App\Models\ResidentialRecord;
use App\Models\StudentCommitteePosition;
use App\Models\StudentParticipation;
use App\Support\ActivityStudentReachMetrics;
use App\Models\User;
use App\Support\ActivityParticipationMetrics;
use App\Support\ResidentMeritLeaderboard;
use Illuminate\Pagination\LengthAwarePaginator;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Http\Controllers\BusScheduleController;
use App\Http\Controllers\StudentParticipationController;

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::get('/forgot-password', [PasswordResetController::class, 'createRequest'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'createResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
Route::get('/dashboard', [AuthenticatedSessionController::class, 'redirectToDashboard'])
    ->middleware('auth')
    ->name('dashboard');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/student/dashboard', function (Request $request) {
    $studentId = strtoupper(trim((string) $request->user()->student_id));

    $activities = $studentId === ''
        ? collect()
        : ActivityParticipation::query()
            ->whereRaw('UPPER(TRIM(student_id)) = ?', [$studentId])
            ->with('activityApplication:id,activity_name,organization,start_at,venue,merit_tier,google_sheet_url')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->get([
                'id',
                'activity_application_id',
                'academic_year',
                'semester',
                'student_id',
                'role',
                'merit_allocation',
            ])
            ->map(fn (ActivityParticipation $participation) => [
                'id' => $participation->id,
                'activity_name' => $participation->activityApplication?->activity_name ?? 'Activity no longer available',
                'organization' => $participation->activityApplication?->organization,
                'start_at' => $participation->activityApplication?->start_at,
                'venue' => $participation->activityApplication?->venue,
                'merit_tier' => $participation->activityApplication?->merit_tier,
                'google_sheet_url' => $participation->activityApplication?->google_sheet_url,
                'academic_year' => $participation->academic_year,
                'semester' => $participation->semester,
                'participation_role' => $participation->role,
                'merit_allocation' => $participation->merit_allocation,
            ]);

    return Inertia::render('Student/Dashboard', [
        'activities' => $activities,
        'studentName' => $request->user()->name,
        'currentDuty' => app(StudentDutyRosterData::class)->currentAssignment(),
    ]);

})->middleware(['auth', 'role:student'])->name('student.dashboard');

Route::get('/student/duty-roster', [StudentDutyRosterController::class, 'index'])
    ->middleware(['auth', 'role:student'])
    ->name('student.duty-roster');
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/student/dashboard', [StudentOrganizationChartController::class, 'dashboard'])
        ->name('student.dashboard');
    Route::get('/student/organization-chart', [StudentOrganizationChartController::class, 'index'])
        ->name('student.organization-chart');
    Route::get('/student/duty-roster', [StudentDutyRosterController::class, 'index'])
        ->name('student.duty-roster');
});

Route::get('/student/merit', function (Request $request) {
    $participations = ActivityParticipation::query()
        ->whereRaw('LOWER(student_email) = ?', [mb_strtolower($request->user()->email)])
        ->with('activityApplication:id,activity_name')
        ->orderByDesc('academic_year')
        ->orderByDesc('semester')
        ->orderByDesc('id')
        ->get([
            'id',
            'activity_application_id',
            'academic_year',
            'semester',
            'role',
            'merit_allocation',
        ]);

    return Inertia::render('Student/Merit', [
        'participations' => $participations,
        'totalMerit' => $participations->sum('merit_allocation'),
        'activityCount' => $participations->pluck('activity_application_id')->unique()->count(),
        'studentName' => $request->user()->name,
    ]);
})->middleware(['auth', 'role:student'])->name('student.merit');

Route::middleware(['auth', 'role:staff,admin'])->group(function () {

// =====================================================
// STAFF HOMEPAGE
// =====================================================

Route::get('/staff/dashboard', function (Request $request) {
    $applications = ActivityApplication::query()
        ->where('felo_id', $request->user()->getAuthIdentifier());
    $statusCounts = (clone $applications)
        ->selectRaw('status, COUNT(*) AS total')
        ->groupBy('status')
        ->pluck('total', 'status')
        ->all();
    $residentMerit = ResidentMeritLeaderboard::forCurrentResidents();

    return Inertia::render('Staff/Dashboard', [
        'metrics' => [
            'totalApplications' => array_sum($statusCounts),
            'pendingApplications' => $statusCounts['pending'] ?? 0,
            'approvedActivities' => $statusCounts['approved'] ?? 0,
            'participationRecords' => StudentParticipation::query()->count(),
        ],
        'topMeritStudents' => $residentMerit->take(5)->values(),
        'applicationStatusCounts' => [
            'draft' => $statusCounts['draft'] ?? 0,
            'pending' => $statusCounts['pending'] ?? 0,
            'approved' => $statusCounts['approved'] ?? 0,
            'rejected' => $statusCounts['rejected'] ?? 0,
        ],
        'recentApplications' => (clone $applications)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(5, ['id', 'activity_name', 'status', 'start_at', 'created_at', 'updated_at'])
            ->withQueryString(),
    ]);
})->name('staff.dashboard');

Route::get('/staff/student-merit', function () {
    $allStudents = ResidentMeritLeaderboard::forCurrentResidents();
    $perPage = 30;
    $currentPage = LengthAwarePaginator::resolveCurrentPage();

    return Inertia::render('Staff/MeritLeaderboard', [
        'students' => new LengthAwarePaginator(
            $allStudents->forPage($currentPage, $perPage)->values(),
            $allStudents->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        ),
    ]);
})->name('staff.student-merit.index');

Route::get('/', function (Request $request) {
    if ($request->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return Inertia::render('ActivityApplication', [
        'applications' => ActivityApplication::query()
            ->when($request->user(), fn ($query, $user) => $query->where('felo_id', $user->getAuthIdentifier()))
            ->with('paperworkDocuments')
            ->withCount('paperworkDocuments')
            ->latest()
            ->get()
            ->each(function (ActivityApplication $application) {
                $files = $application->paperworkDocuments
                    ->map(fn ($document) => [
                        'name' => $document->original_name,
                        'url' => route('activity-applications.document-file', [
                            'application' => $application->id,
                            'document' => $document->id,
                        ]),
                    ]);

                if ($application->proposal_document_path) {
                    $files->prepend([
                        'name' => basename($application->proposal_document_path),
                        'url' => route('activity-applications.document', $application),
                    ]);
                }

                $application->setAttribute('paperwork_files', $files->values());
                $application->setAttribute(
                    'paperwork_document_count',
                    $application->paperwork_documents_count + ($application->proposal_document_path ? 1 : 0),
                );
            }),
    ]);
})->name('staff');

Route::post('/activity-applications', [ActivityApplicationController::class, 'store'])
    ->name('activity-applications.store');

Route::patch('/activity-applications/{application}', [ActivityApplicationController::class, 'update'])
    ->name('activity-applications.update');
Route::get('/activity-applications/{application}/document', [ActivityApplicationController::class, 'staffDocument'])
    ->name('activity-applications.document');
Route::get(
    '/activity-applications/{application}/documents/{document}',
    [ActivityApplicationController::class, 'staffDocumentFile'],
)->whereNumber('document')
    ->name('activity-applications.document-file');
Route::get('/activity-applications/{application}/students', [ActivityApplicationController::class, 'students'])
    ->name('activity-applications.students');
Route::post('/activity-applications/{application}/students', [ActivityApplicationController::class, 'storeStudent'])
    ->name('activity-applications.students.store');
Route::get('/activity-applications/{application}/students/csv', [ActivityApplicationController::class, 'studentsCsv'])
    ->name('activity-applications.students.csv');

Route::get('/staff/students/upload', [StudentParticipationUploadController::class, 'create'])
    ->name('staff.students.upload.create');
Route::post('/staff/students/upload/preview', [StudentParticipationUploadController::class, 'preview'])
    ->name('staff.students.upload.preview');
Route::post('/staff/students/upload/registered', [StudentParticipationUploadController::class, 'addRegisteredStudent'])
    ->name('staff.students.upload.registered');
Route::post('/staff/students/upload', [StudentParticipationUploadController::class, 'store'])
    ->name('staff.students.upload.store');
Route::get('/staff/students/upload/rules', [StudentParticipationUploadController::class, 'rules'])
    ->name('staff.students.upload.rules');
Route::patch('/staff/students/{participation}', [StudentParticipationUploadController::class, 'update'])
    ->name('staff.students.update');

});

Route::post(
    '/staff/participation-records/awarded/{type}',
    [StudentParticipationController::class, 'importAwarded']
)->whereIn('type', ['participation', 'committee']);

Route::patch(
    '/staff/participation-records/awarded/{type}/{record}',
    [StudentParticipationController::class, 'updateAwarded']
)->whereIn('type', ['participation', 'committee'])
 ->whereNumber('record');

Route::delete(
    '/staff/participation-records/awarded/{type}/{record}',
    [StudentParticipationController::class, 'deleteAwarded']
)->whereIn('type', ['participation', 'committee'])
 ->whereNumber('record');

// =====================================================
    // LIVE ATTENDANCE TRACKING
    // =====================================================

    Route::middleware(['auth', 'role:staff,admin'])->group(function () {
    Route::get('/staff/live-attendance', [
        \App\Http\Controllers\StaffAttendanceController::class,
        'index'
    ]);

    Route::post('/staff/live-attendance', [
        \App\Http\Controllers\StaffAttendanceController::class,
        'store'
    ]);

    Route::post('/staff/live-attendance/{window}/confirm', [
        \App\Http\Controllers\StaffAttendanceController::class,
        'confirm'
    ])->whereNumber('window');
});

Route::middleware(['auth', 'role:admin'])->group(function () {

Route::get('/admin/dashboard', function () {
    $applications = ActivityApplication::query();
    $statusCounts = (clone $applications)
        ->selectRaw('status, COUNT(*) as aggregate')
        ->groupBy('status')
        ->pluck('aggregate', 'status');
    $monthlyApplications = (clone $applications)
        ->where('created_at', '>=', now()->startOfMonth()->subMonths(5))
        ->get(['created_at'])
        ->groupBy(fn (ActivityApplication $application) => $application->created_at->format('Y-m'));
    $activeReservations = HostelReservation::query()
        ->where(function ($query) {
            $query->where('status', 'confirmed')
                ->orWhere(function ($query) {
                    $query->where('status', 'held')
                        ->where('hold_expires_at', '>', now());
                });
        });
    $studentAccounts = User::query()->where('role', 'student');
    $accountStatusCounts = (clone $studentAccounts)
        ->selectRaw('account_status, COUNT(*) as aggregate')
        ->groupBy('account_status')
        ->pluck('aggregate', 'account_status');
    $staffAccounts = User::query()->where('role', 'staff');
    $staffAccountStatusCounts = (clone $staffAccounts)
        ->selectRaw('account_status, COUNT(*) as aggregate')
        ->groupBy('account_status')
        ->pluck('aggregate', 'account_status');

    $residentialRecords = ResidentialRecord::query()->whereNotNull('confirmed_at');
    $toIso8601 = static fn (?string $timestamp): ?string => $timestamp
        ? \Illuminate\Support\Carbon::parse($timestamp, config('app.timezone'))->toIso8601String()
        : null;
    $latestResidentialSync = DB::table('sync_logs')
        ->where('source', 'admin_residential_record_entry')
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->first();
    $recentSyncLogs = DB::table('sync_logs')
        ->where('source', 'admin_residential_record_entry')
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->limit(1)
        ->get()
        ->map(fn ($log) => [
            'id' => $log->id,
            'source' => $log->source,
            'status' => $log->status,
            'started_at' => $toIso8601($log->started_at),
            'completed_at' => $toIso8601($log->completed_at),
            'result_counts' => $log->result_counts
                ? json_decode($log->result_counts, true, 512, JSON_THROW_ON_ERROR)
                : [],
        ])
        ->values();
    $newResidents = ResidentialRecord::query()
        ->where('residential_status', 'resident')
        ->where('confirmed_at', '>=', now()->startOfMonth())
        ->count();

    $eligibleAccounts = (clone $studentAccounts)
        ->whereIn('account_status', ['active', 'inactive'])
        ->whereNotNull('student_id')
        ->get(['student_id']);
    $accountRecords = ResidentialRecord::query()
        ->whereNotNull('confirmed_at')
        ->whereIn('student_id', $eligibleAccounts->pluck('student_id'))
        ->get()
        ->groupBy('student_id');
    $approachingDeactivation = $eligibleAccounts->filter(function (User $account) use ($accountRecords) {
        $records = $accountRecords->get($account->student_id, collect())
            ->sortByDesc(function (ResidentialRecord $record) {
                preg_match('/^(\d{4})\/\d{4}$/', $record->academic_session, $matches);

                return ((int) ($matches[1] ?? 0) * 2) + $record->semester;
            })
            ->values();
        $latest = $records->first();
        $previous = $records->get(1);

        if (
            ! $latest
            || $latest->residential_status !== 'non_resident'
            || ! $latest->semester_completed_at
        ) {
            return false;
        }

        if (! $previous) {
            return true;
        }

        preg_match('/^(\d{4})\/\d{4}$/', $latest->academic_session, $latestSession);
        preg_match('/^(\d{4})\/\d{4}$/', $previous->academic_session, $previousSession);
        $latestSequence = ((int) ($latestSession[1] ?? 0) * 2) + $latest->semester;
        $previousSequence = ((int) ($previousSession[1] ?? 0) * 2) + $previous->semester;

        return $previousSequence !== $latestSequence - 1
            || $previous->residential_status !== 'non_resident'
            || ! $previous->semester_completed_at;
    })->count();

    $activitySince = now()->subDays(3);
    $recentActivity = collect();

    DB::table('activity_logs')
        ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
        ->where('activity_logs.logged_at', '>=', $activitySince)
        ->orderByDesc('activity_logs.logged_at')
        ->get([
            'activity_logs.id',
            'activity_logs.action_type',
            'activity_logs.description',
            'activity_logs.logged_at',
            'users.name as user_name',
        ])
        ->each(function ($log) use ($recentActivity) {
            $recentActivity->push([
                'id' => 'activity-' . $log->id,
                'user' => $log->user_name ?? 'System',
                'action' => $log->description ?: str_replace('_', ' ', $log->action_type),
                'date' => $log->logged_at,
                'icon' => str_contains($log->action_type, 'residential') ? 'sync' : 'manage_accounts',
            ]);
        });

    AccountStatusHistory::query()
        ->with(['user:id,name,student_id', 'changedBy:id,name'])
        ->where('effective_at', '>=', $activitySince)
        ->latest('effective_at')
        ->get()
        ->each(function (AccountStatusHistory $change) use ($recentActivity) {
                $studentName = $change->user?->name ?? 'Student account';
                $recentActivity->push([
                    'id' => 'account-' . $change->id,
                    'user' => $change->changedBy?->name ?? 'System',
                    'action' => "{$studentName} account changed from {$change->previous_status} to {$change->new_status}",
                    'date' => $change->effective_at?->toIso8601String(),
                    'icon' => 'manage_accounts',
                ]);
        });

    HostelAuditLog::query()
        ->with(['actor:id,name', 'bed.room.block'])
        ->where('occurred_at', '>=', $activitySince)
        ->latest('occurred_at')
        ->get()
        ->each(function (HostelAuditLog $log) use ($recentActivity) {
                $room = $log->bed?->room?->room_number;
                $recentActivity->push([
                    'id' => 'hostel-' . $log->id,
                    'user' => $log->actor?->name ?? 'System',
                    'action' => ucfirst(str_replace('_', ' ', $log->action))
                        . ($room ? " for room {$room}" : ''),
                    'date' => $log->occurred_at?->toIso8601String(),
                    'icon' => 'hotel',
                ]);
        });

    $recentActivity = $recentActivity
        ->filter(fn (array $activity) => $activity['date'] !== null)
        ->sortByDesc('date')
        ->values();

    return Inertia::render('Admin/Dashboard', [
        'metrics' => [
            'totalApplications' => (clone $applications)->count(),
            'pendingApplications' => (int) ($statusCounts['pending'] ?? 0),
            'approvedActivities' => (int) ($statusCounts['approved'] ?? 0),
            'registeredParticipants' => ActivityParticipation::query()->count(),
            'uniqueStudents' => ActivityParticipation::query()->distinct('student_id')->count('student_id'),
            'participationRecords' => StudentParticipation::query()->count(),
            'committeePositions' => StudentCommitteePosition::query()->count(),
            'hostelRooms' => HostelRoom::query()->count(),
            'hostelBeds' => HostelBed::query()->count(),
            'activeReservations' => (clone $activeReservations)->count(),
            'busSchedules' => BusSchedule::query()->count(),
            'picContacts' => PicDirectory::query()->count(),
            'totalStudentAccounts' => (clone $studentAccounts)->count(),
            'totalStaffAccounts' => (clone $staffAccounts)->count(),
            'activeStudentAccounts' => (int) ($accountStatusCounts['active'] ?? 0),
            'activeStaffAccounts' => (int) ($staffAccountStatusCounts['active'] ?? 0),
            'inactiveStaffAccounts' => (int) ($staffAccountStatusCounts['inactive'] ?? 0),
            'deactivatedStaffAccounts' => (int) ($staffAccountStatusCounts['deactivated'] ?? 0),
            'inactiveAccounts' => (int) ($accountStatusCounts['inactive'] ?? 0),
            'deactivatedAccounts' => (int) ($accountStatusCounts['deactivated'] ?? 0),
            'approachingDeactivation' => $approachingDeactivation,
            'newResidents' => $newResidents,
            'latestResidentialSyncAt' => $toIso8601($latestResidentialSync?->completed_at),
            'latestResidentialSyncStatus' => $latestResidentialSync?->status,
            'residentialRecords' => (clone $residentialRecords)->count(),
        ],
        'statusCounts' => [
            'draft' => (int) ($statusCounts['draft'] ?? 0),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ],
        'monthlyApplications' => collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($monthlyApplications) {
                $month = now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'label' => $month->format('M'),
                    'count' => $monthlyApplications->get($month->format('Y-m'), collect())->count(),
                ];
            })
            ->values(),
        'studentParticipationSummary' => ActivityParticipationMetrics::forApplications($applications),
        'staffAccounts' => (clone $staffAccounts)
            ->latest()
            ->limit(5)
            ->get(['id', 'name', 'email', 'account_status', 'created_at'])
            ->map(fn (User $staff) => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'account_status' => $staff->account_status,
                'created_at' => $staff->created_at?->toIso8601String(),
            ]),
        'recentActivity' => $recentActivity,
        'residentialSyncLog' => $recentSyncLogs,
    ]);
})->name('admin.dashboard');

Route::get(
    '/admin/residential-record-sync-logs',
    [ResidentialRecordSyncLogController::class, 'index']
)->name('admin.residential-sync-logs.index');

Route::get('/admin/accounts', [AccountManagementController::class, 'index'])
    ->name('admin.accounts.index');
Route::post('/admin/accounts/staff', [AccountManagementController::class, 'storeStaffAccount'])
    ->name('admin.accounts.staff.store');
Route::post('/admin/accounts/residential-records', [AccountManagementController::class, 'storeResidentialRecord'])
    ->name('admin.accounts.residential-records.store');
Route::patch('/admin/accounts/{user}/status', [AccountManagementController::class, 'updateStatus'])
    ->name('admin.accounts.status.update');
Route::post('/admin/accounts/{user}/password-setup', [AccountManagementController::class, 'sendPasswordSetupLink'])
    ->name('admin.accounts.password-setup');

Route::get('/admin/students/upload', [StudentParticipationUploadController::class, 'create'])
    ->name('admin.students.upload.create');
Route::post('/admin/students/upload/preview', [StudentParticipationUploadController::class, 'preview'])
    ->name('admin.students.upload.preview');
Route::post('/admin/students/upload/registered', [StudentParticipationUploadController::class, 'addRegisteredStudent'])
    ->name('admin.students.upload.registered');
Route::post('/admin/students/upload', [StudentParticipationUploadController::class, 'store'])
    ->name('admin.students.upload.store');
Route::get('/admin/students/upload/rules', [StudentParticipationUploadController::class, 'rules'])
    ->name('admin.students.upload.rules');
Route::patch('/admin/students/{participation}', [StudentParticipationUploadController::class, 'update'])
    ->name('admin.students.update');

});

Route::middleware(['auth', 'role:admin'])->group(function () {

Route::get('/admin', function () {

    $chatbot = ChatbotInfo::query()->find(request()->query('chatbot_id'))
        ?? ChatbotInfo::query()->first();

    if ($chatbot === null) {
        $chatbot = ChatbotInfo::create([
            'content_id' => 'INFO-KTR-001',
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Room Registration Procedures & Guidelines',
            'keywords' => 'registration, guidelines, room booking, step by step',
            'content' => "1. Check Registration Period: Ensure your cohort's window is active in the KTR Portal.\n2. Browse Available Blocks: Review room configurations for Block TR01 - TR06.\n3. Review Eligibility & Merit Cutoff: Verify minimum collegiate merit requirement (>= 65 merit points).\n4. Select Desired Room & Bed: Choose your vacant bed slot (Bed A or Bed B).\n5. Confirm & Submit Reservation: Finalize acknowledgment of UTM Residential Regulations.\n6. Need Assistance? Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.",
            'faqs' => [
                ['question' => 'When can I register for a room?', 'answer' => 'Check the active registration period in the KTR Portal.'],
                ['question' => 'What is the minimum merit requirement?', 'answer' => 'A minimum of 65 merit points is required.'],
                ['question' => 'Who can help me with registration?', 'answer' => 'Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.'],
            ],
            'status' => 'not deployed',
        ]);
    }

    $chatbotEntries = ChatbotInfo::query()
        ->orderBy('id')
        ->get([
            'id',
            'content_id',
            'category',
            'target_audience',
            'title',
            'keywords',
            'content',
            'faqs',
            'status',
            'updated_at',
        ]);
    $chatbotEntryIds = $chatbotEntries->pluck('id');
    $chatbotLogs = ChatbotInfoLog::query()
        ->whereIn('chatbot_info_id', $chatbotEntryIds)
        ->whereIn('action', [
            'Draft saved',
            'Deployed',
            'Version deleted',
            'Version restored',
            'Permanently deleted',
        ])
        ->latest('id')
        ->limit(5)
        ->get();
    $chatbotVersions = ChatbotInfoVersion::query()
        ->with('chatbotInfo:id,content_id,title,category,status')
        ->latest('updated_at')
        ->latest('id')
        ->get();
    $recentlyDeletedVersions = ChatbotInfoVersion::onlyTrashed()
        ->with('chatbotInfo:id,content_id,title,category')
        ->latest('deleted_at')
        ->get();
    $lastDeployedVersion = $chatbotVersions->firstWhere('status', 'deployed');

    $applications = ActivityApplication::query()
        ->whereIn('status', [
            'pending',
            'approved',
            'rejected',
        ])
        ->with('paperworkDocuments')
        ->latest()
        ->get()
        ->each(function (ActivityApplication $application) {
            $files = $application->paperworkDocuments
                ->map(fn ($document) => [
                    'name' => $document->original_name,
                    'url' => route('admin.activity-applications.document-file', [
                        'application' => $application->id,
                        'document' => $document->id,
                    ]),
                ]);

            if ($application->proposal_document_path) {
                $files->prepend([
                    'name' => basename($application->proposal_document_path),
                    'url' => route('admin.activity-applications.document', $application),
                ]);
            }

            $application->setAttribute('paperwork_files', $files->values());
            $application->setAttribute('has_proposal_document', $files->isNotEmpty());
        });

    return Inertia::render('Admin', [
        'applications' => $applications,
        'chatbot' => $chatbot,
        'chatbotLogs' => $chatbotLogs,
        'chatbotVersions' => $chatbotVersions,
        'chatbotEntries' => $chatbotEntries,
        'recentlyDeletedVersions' => $recentlyDeletedVersions,
        'recentlyDeletedCount' => $recentlyDeletedVersions->count(),
        'lastDeployedAt' => $lastDeployedVersion?->updated_at,
        'showChatbot' => request()->query('modal') === 'chatbot',
        'successMessage' => session('success'),
        'notificationWarning' => session('notificationWarning'),
    ]);

})->name('admin');

Route::patch('/admin/activity-applications/{application}', [ActivityApplicationController::class, 'review'])
    ->name('admin.activity-applications.review');

Route::delete('/admin/activity-applications/{application}', [ActivityApplicationController::class, 'adminDestroy'])
    ->name('admin.activity-applications.destroy');

Route::get(
    '/admin/activity-applications/{application}/documents/{document}',
    [ActivityApplicationController::class, 'documentFile'],
)->whereNumber('document')
    ->name('admin.activity-applications.document-file');

Route::get('/admin/activity-applications/{application}/document', [ActivityApplicationController::class, 'document'])
    ->name('admin.activity-applications.document');

});
// =====================================================
// PIC DIRECTORY MANAGEMENT
// =====================================================

// Student Support - PIC Directory (Sprint 3)
Route::get(
    '/student/support',
    [PicDirectoryController::class, 'studentIndex']
)->middleware(['auth', 'role:student'])
  ->name('student.support');

// Public PIC Directory (Read Only)
Route::get(
    '/pic-directory',
    [PicDirectoryController::class, 'publicIndex']
)->name('pic-directory.public');


// Student MyRoom
Route::get(
    '/student/hostel/my-room',
    [MyRoomController::class, 'index']
)->name('student.hostel.my-room');

Route::middleware(['auth', 'role:admin'])->group(function () {

// Admin PIC Directory
Route::get(
    '/admin/pic-directory',
    [PicDirectoryController::class, 'index']
)->name('admin.pic-directory.index');

// Add PIC
Route::post(
    '/admin/pic-directory',
    [PicDirectoryController::class, 'store']
)->name('admin.pic-directory.store');

// Update PIC
Route::post(
    '/admin/pic-directory/{picDirectory}',
    [PicDirectoryController::class, 'update']
)->name('admin.pic-directory.update');

// Delete PIC
Route::delete(
    '/admin/pic-directory/{picDirectory}',
    [PicDirectoryController::class, 'destroy']
)->name('admin.pic-directory.destroy');

Route::get('/admin/fellow-duty', [FellowDutyManagementController::class, 'index'])
    ->name('admin.fellow-duty.index');
Route::post('/admin/fellow-duty', [FellowDutyManagementController::class, 'store'])
    ->name('admin.fellow-duty.store');
Route::put('/admin/fellow-duty/{fellowDutyRoster}', [FellowDutyManagementController::class, 'update'])
    ->name('admin.fellow-duty.update');
Route::delete('/admin/fellow-duty/{fellowDutyRoster}', [FellowDutyManagementController::class, 'destroy'])
    ->name('admin.fellow-duty.destroy');

// =====================================================
// CHATBOT MANAGEMENT
// =====================================================

Route::post(
    '/chatbot-info',
    [ChatbotInfoController::class, 'store']
)->name('chatbot.store');

Route::put(
    '/chatbot-info/{id}',
    [ChatbotInfoController::class, 'update']
)->name('chatbot.update');

Route::delete(
    '/chatbot-info/{id}',
    [ChatbotInfoController::class, 'destroy']
)->name('chatbot.destroy');

Route::post(
    '/chatbot-info/{id}/deploy',
    [ChatbotInfoController::class, 'deploy']
)->name('chatbot.deploy');

Route::post(
    '/chatbot-info/{id}/versions/{versionId}/deploy',
    [ChatbotInfoController::class, 'deployVersion']
)->name('chatbot.versions.deploy');

Route::post(
    '/chatbot-info/{id}/submit',
    [ChatbotInfoController::class, 'deploy']
)->name('chatbot.submit');

Route::delete(
    '/chatbot-info/{id}/versions/{versionId}',
    [ChatbotInfoController::class, 'destroyVersion']
)->name('chatbot.versions.destroy');

Route::post(
    '/chatbot-info/{id}/versions/{versionId}/restore',
    [ChatbotInfoController::class, 'restoreVersion']
)->name('chatbot.versions.restore');

Route::delete(
    '/chatbot-info/{id}/versions/{versionId}/permanently',
    [ChatbotInfoController::class, 'permanentlyDeleteVersion']
)->name('chatbot.versions.permanently-delete');

Route::get('/chatbot-ui', function () {
    return redirect()->route('admin', [
        'modal' => 'chatbot',
    ]);
});


// =====================================================
// ADMIN SUPPORT
// =====================================================

Route::get('/admin/support', function () {
    return inertia('AdminSupport');
});


// =====================================================
// HOSTEL MANAGEMENT
// =====================================================

// Hostel Room Inventory

Route::get(
    '/admin/hostel/rooms',
    [HostelInventoryController::class, 'index']
)->name('admin.hostel.rooms.index');

Route::patch(
    '/admin/hostel/reservations/{reservation}/move',
    [HostelPlacementController::class, 'move']
)->name('admin.hostel.reservations.move');

Route::patch(
    '/admin/hostel/reservations/{reservation}/release',
    [HostelPlacementController::class, 'release']
)->name('admin.hostel.reservations.release');

// Hostel Activity History
Route::get(
    '/admin/hostel/activity-history',
    [HostelActivityHistoryController::class, 'index']
)->name('admin.hostel.activity-history.index');

 // =====================================================
 // BUS SCHEDULE MANAGEMENT
 // =====================================================

 // Display bus schedules by academic session
Route::get(
    '/admin/bus-schedule',
    [BusScheduleController::class, 'index']
)->name('admin.bus-schedule');

 // Upload or replace a bus schedule
Route::post(
    '/admin/bus-schedule',
    [BusScheduleController::class, 'store']
)->name('admin.bus-schedule.store');

 // =====================================================
 // HOSTEL BED RESTRICTIONS
 // =====================================================

 // Store Bed Restrictions
 Route::post(
     '/admin/hostel/beds/{bed}/restrictions',
     [HostelAvailabilityController::class, 'store']
 )->name('admin.hostel.beds.restrictions.store');

// Restore Bed Restrictions & Block Eligibility
Route::patch(
    '/admin/hostel/beds/{bed}/restrictions/{restriction}/restore',
    [HostelAvailabilityController::class, 'restore']
)->name('admin.hostel.beds.restrictions.restore');

Route::post(
    '/admin/hostel/blocks/{block}/closures',
    [HostelAvailabilityController::class, 'closeBlock']
)->name('admin.hostel.blocks.closures.store');

Route::patch(
    '/admin/hostel/blocks/{block}/closures/{closure}/reopen',
    [HostelAvailabilityController::class, 'reopenBlock']
)->name('admin.hostel.blocks.closures.reopen');

Route::get(
    '/admin/hostel/block-eligibility',
    [HostelBlockEligibilityController::class, 'index']
)->name('admin.hostel.block-eligibility.index');

Route::patch(
    '/admin/hostel/blocks/{block}/eligibility',
    [HostelBlockEligibilityController::class, 'update']
)->name('admin.hostel.block-eligibility.update');
});

Route::middleware(['auth', 'role:staff,admin'])->group(function () {

 // =====================================================
 // STUDENT PARTICIPATION RECORDS
 // =====================================================

 Route::get(
     '/staff/participation-records',
     [StudentParticipationController::class, 'index']
 )->name('staff.participation.index');

 Route::post(
     '/staff/participation-records/import/{type}',
     [StudentParticipationController::class, 'import']
 )->whereIn('type', ['participation', 'committee'])
  ->name('staff.participation.import');

 Route::patch(
     '/staff/participation-records/{type}/{record}',
     [StudentParticipationController::class, 'update']
 )->whereIn('type', ['participation', 'committee'])
  ->name('staff.participation.update');

 // Delete an individual record
 Route::delete(
     '/staff/participation-records/{type}/{record}',
     [StudentParticipationController::class, 'destroy']
 )->whereIn('type', ['participation', 'committee'])
  ->whereNumber('record')
  ->name('staff.participation.destroy');

 // Delete all records for a selected category
 Route::delete(
     '/staff/participation-records/{type}',
     [StudentParticipationController::class, 'destroyAll']
 )->whereIn('type', ['participation', 'committee'])
  ->name('staff.participation.destroy-all');

// Preview original uploaded spreadsheet
Route::get(
    '/staff/participation-records/uploads/{batch}/preview',
    [StudentParticipationController::class, 'previewOriginal']
)->whereNumber('batch')
  ->name('staff.participation.uploads.preview');

// Download original uploaded spreadsheet
Route::get(
    '/staff/participation-records/uploads/{batch}/download',
    [StudentParticipationController::class, 'downloadOriginal']
)->whereNumber('batch')
  ->name('staff.participation.uploads.download');

 // Delete records from one uploaded file
 Route::delete(
     '/staff/participation-records/uploads/{batch}',
     [StudentParticipationController::class, 'destroyBatch']
 )->whereNumber('batch')
  ->name('staff.participation.uploads.destroy');

});

Route::middleware(['auth', 'role:admin'])->group(function () {

    // =====================================================
    //                  MERIT TYPE MANAGEMENT
    // =====================================================
    Route::prefix('admin/master-data/merit')->name('admin.master-data.merit.')->group(function () {
        Route::get(
            '/',
            [\App\Http\Controllers\Admin\MeritTypeController::class, 'index']
        )->name('index');
        Route::post(
            '/',
            [\App\Http\Controllers\Admin\MeritTypeController::class, 'store']
        )->name('store');
        Route::put(
            '/{meritType}',
            [\App\Http\Controllers\Admin\MeritTypeController::class, 'update']
        )->name('update');
        Route::delete(
            '/{meritType}',
            [\App\Http\Controllers\Admin\MeritTypeController::class, 'destroy']
        )->name('destroy');
    });
});

// STUDENT CAN VIEW MERIT
Route::get('/student/merit', fn () => \Inertia\Inertia::render('Student/ViewMerit'))->name('student.merit');
Route::get('/admin/master-data/roles', fn () => \Inertia\Inertia::render('Admin/RolesManagement'))->name('admin.master-data.roles.index');

//SIMULATION ROUTES

Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::get(
        '/admin/hostel/simulation/students',
        [MockStudentSimulationController::class, 'index']
    )->name('admin.hostel.simulation.students.index');

    Route::post(
        '/admin/hostel/simulation/students/preview',
        [MockStudentSimulationController::class, 'previewWorkbook']
    )->name('admin.hostel.simulation.students.preview');

    Route::post(
        '/admin/hostel/simulation/students/import',
        [MockStudentSimulationController::class, 'importStudents']
    )->name('admin.hostel.simulation.students.import');

    Route::get(
        '/admin/hostel/simulation/allocations',
        [MockStudentAllocationController::class, 'index']
    )->name('admin.hostel.simulation.allocations.index');

    Route::post(
        '/admin/hostel/simulation/allocations',
        [MockStudentAllocationController::class, 'store']
    )->name('admin.hostel.simulation.allocations.store');

});

// =====================================================
// GENERATE MERIT REPORT 
// =====================================================

Route::middleware(['auth', 'role:staff,admin'])->group(function () {

    Route::get(
        '/staff/merit-report',
        [MeritReportController::class, 'index']
    )->name('staff.merit-report.index');

    Route::get(
        '/staff/merit-report/pdf',
        [MeritReportController::class, 'export']
    )->name('staff.merit-report.export');

});