<?php

namespace Tests\Feature;

use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\ResidentialRecord;
use App\Models\Student;
use App\Models\User;
use App\Mail\ActivityApplicationDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityApplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    public function test_staff_page_loads_applications_from_the_database(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        ActivityApplication::create([
            'felo_id' => $staff->id,
            'activity_name' => 'Database Activity',
            'status' => 'pending',
        ]);

        $this->actingAs($staff)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityApplication')
                ->has('applications', 1)
                ->where('applications.0.activity_name', 'Database Activity'));
    }

    public function test_admin_visiting_root_is_redirected_to_the_admin_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_authenticated_felo_only_sees_their_activity_applications(): void
    {
        $felo = User::factory()->create();
        ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'My Activity',
            'status' => 'pending',
        ]);
        ActivityApplication::create([
            'activity_name' => 'Another Felo Activity',
            'status' => 'pending',
        ]);

        $this->actingAs($felo)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityApplication')
                ->has('applications', 1)
                ->where('applications.0.activity_name', 'My Activity'));
    }

    public function test_felo_can_view_and_filter_students_for_their_activity(): void
    {
        $felo = User::factory()->create();
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'My Activity',
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'approved',
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $application->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0001',
            'student_name' => 'Participant Student',
            'role' => 'Participant',
            'merit_allocation' => 12,
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $application->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0002',
            'student_name' => 'MT Student',
            'role' => 'MT',
            'merit_allocation' => 15,
        ]);

        $this->actingAs($felo)
            ->get("/activity-applications/{$application->id}/students?role=Participant")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityApplicationStudents')
                ->where('application.activity_name', 'My Activity')
                ->where('selectedRole', 'Participant')
                ->where('roleCounts.MT', 1)
                ->where('roleCounts.Participant', 1)
                ->has('participations.data', 1)
                ->where('participations.data.0.student_name', 'Participant Student'));
    }

    public function test_felo_student_list_paginates_ten_records_per_page(): void
    {
        $felo = User::factory()->create(['role' => 'staff']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Paginated Activity',
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'approved',
        ]);

        foreach (range(1, 11) as $index) {
            ActivityParticipation::create([
                'activity_application_id' => $application->id,
                'academic_year' => '2026/2027',
                'semester' => 1,
                'student_id' => sprintf('A23CS%04d', $index),
                'student_name' => sprintf('Student %02d', $index),
                'role' => 'Participant',
                'merit_allocation' => 0,
            ]);
        }

        $this->actingAs($felo)
            ->get(route('activity-applications.students', $application))
            ->assertInertia(fn (Assert $page) => $page
                ->has('participations.data', 10)
                ->where('participations.total', 11)
                ->where('participations.current_page', 1));

        $this->actingAs($felo)
            ->get(route('activity-applications.students', [$application, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('participations.data', 1)
                ->where('participations.current_page', 2)
                ->where('participations.data.0.student_name', 'Student 11'));
    }

    public function test_felo_can_manually_add_a_student_with_an_active_account(): void
    {
        $felo = User::factory()->create(['role' => 'staff']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Manual Add Activity',
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'approved',
        ]);
        Student::query()->create([
            'student_id' => 'A23CS0003',
            'name' => 'Manual Student',
            'gender' => 'female',
            'ic_number' => '030303-03-0303',
        ]);
        User::factory()->create([
            'role' => 'student',
            'student_id' => 'A23CS0003',
            'name' => 'Manual Student Account',
            'email' => 'manual.student@example.test',
            'account_status' => 'active',
        ]);
        $otherApplication = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Other Activity',
            'academic_year' => '2025/2026',
            'semester' => 2,
            'status' => 'approved',
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $otherApplication->id,
            'academic_year' => '2025/2026',
            'semester' => 2,
            'student_id' => 'A23CS0003',
            'student_name' => 'Manual Student Account',
            'phone_number' => '0123456789',
            'role' => 'Participant',
            'merit_allocation' => 0,
        ]);

        $this->actingAs($felo)
            ->post(route('activity-applications.students.store', $application), [
                'student_id' => ' a23cs0003 ',
                'role' => 'MT',
            ])
            ->assertRedirect(route('activity-applications.students', $application))
            ->assertSessionHas('success', 'Manual Student Account was added to the activity.');

        $this->assertDatabaseHas('activity_participations', [
            'activity_application_id' => $application->id,
            'student_id' => 'A23CS0003',
            'student_name' => 'Manual Student Account',
            'gender' => 'female',
            'ic_number' => '030303-03-0303',
            'phone_number' => '0123456789',
            'role' => 'MT',
            'merit_allocation' => 0,
        ]);

        DB::table('activity_participations')
            ->where('activity_application_id', $application->id)
            ->where('student_id', 'A23CS0003')
            ->update([
                'gender' => null,
                'ic_number' => null,
                'phone_number' => null,
            ]);

        $this->actingAs($felo)
            ->get(route('activity-applications.students', $application))
            ->assertInertia(fn (Assert $page) => $page
                ->where('application.status', 'approved')
                ->where('roleCounts.MT', 1)
                ->where('participations.data.0.student_name', 'Manual Student Account')
                ->where('participations.data.0.gender', 'female')
                ->where('participations.data.0.ic_number', '030303-03-0303')
                ->where('participations.data.0.phone_number', '0123456789')
                ->where('participations.data.0.role', 'MT'));

        $this->actingAs($felo)
            ->post(route('activity-applications.students.store', $application), [
                'student_id' => 'A23CS0003',
                'role' => 'MT',
            ])
            ->assertSessionHasErrors([
                'student_id' => 'This student is already listed for the activity.',
            ]);
    }

    public function test_manual_student_add_requires_an_active_student_account(): void
    {
        $felo = User::factory()->create(['role' => 'staff']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Manual Add Activity',
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'approved',
        ]);
        $studentCount = User::query()->count();

        $this->actingAs($felo)
            ->post(route('activity-applications.students.store', $application), [
                'student_id' => 'MISSING001',
                'role' => 'Participant',
            ])
            ->assertSessionHasErrors([
                'student_id' => 'Student account not found or inactive. Contact an administrator to verify the matric number or create/activate the account.',
            ]);

        $this->assertSame($studentCount, User::query()->count());
        $this->assertDatabaseMissing('activity_participations', [
            'activity_application_id' => $application->id,
            'student_id' => 'MISSING001',
        ]);
    }

    public function test_felo_cannot_view_another_felos_student_list(): void
    {
        $application = ActivityApplication::create([
            'felo_id' => User::factory()->create()->id,
            'activity_name' => 'Private Activity',
            'status' => 'approved',
        ]);

        $this->actingAs(User::factory()->create())
            ->get("/activity-applications/{$application->id}/students")
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('activity-applications.students.store', $application), [
                'student_id' => 'A23CS0003',
            ])
            ->assertForbidden();
    }

    public function test_student_list_and_csv_are_unavailable_before_application_approval(): void
    {
        $felo = User::factory()->create(['role' => 'staff']);

        foreach (['pending', 'rejected', 'draft'] as $status) {
            $application = ActivityApplication::create([
                'felo_id' => $felo->id,
                'activity_name' => ucfirst($status) . ' Activity',
                'status' => $status,
            ]);

            $this->actingAs($felo)
                ->get(route('activity-applications.students', $application))
                ->assertForbidden();

            $this->actingAs($felo)
                ->get(route('activity-applications.students.csv', $application))
                ->assertForbidden();
        }
    }

    public function test_felo_can_download_csv_for_all_students_in_their_activity(): void
    {
        $felo = User::factory()->create();
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'My Activity',
            'academic_year' => '2026/2027',
            'semester' => 1,
            'status' => 'approved',
        ]);
        foreach ([
            ['A23CS0001', 'Participant Student', 'Participant'],
            ['A23CS0002', 'MT Student', 'MT'],
        ] as [$studentId, $studentName, $role]) {
            ActivityParticipation::create([
                'activity_application_id' => $application->id,
                'academic_year' => '2026/2027',
                'semester' => 1,
                'student_id' => $studentId,
                'student_name' => $studentName,
                'role' => $role,
                'merit_allocation' => 12,
            ]);
        }

        $response = $this->actingAs($felo)
            ->get("/activity-applications/{$application->id}/students/csv");

        $response
            ->assertOk()
            ->assertDownload('my-activity-students.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Participant Student', $csv);
        $this->assertStringContainsString('MT Student', $csv);
        $this->assertStringNotContainsString('Current College', $csv);
    }

    public function test_felo_cannot_download_another_felos_student_csv(): void
    {
        $application = ActivityApplication::create([
            'felo_id' => User::factory()->create()->id,
            'activity_name' => 'Private Activity',
            'status' => 'approved',
        ]);

        $this->actingAs(User::factory()->create())
            ->get("/activity-applications/{$application->id}/students/csv")
            ->assertForbidden();
    }

    public function test_felo_can_view_uploaded_paperwork_from_application_details(): void
    {
        Storage::fake('local');
        $felo = User::factory()->create(['role' => 'staff']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Paperwork Activity',
            'status' => 'pending',
        ]);
        Storage::disk('local')->put('activity-proposals/proposal.pdf', '%PDF-1.4 proposal');
        Storage::disk('local')->put('activity-proposals/supporting.pdf', '%PDF-1.4 supporting');
        $application->update(['proposal_document_path' => 'activity-proposals/proposal.pdf']);
        $application->paperworkDocuments()->create([
            'original_name' => 'supporting.pdf',
            'file_path' => 'activity-proposals/supporting.pdf',
        ]);

        $this->actingAs($felo)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.0.paperwork_document_count', 2)
                ->has('applications.0.paperwork_files', 2)
                ->where('applications.0.paperwork_files.0.name', 'proposal.pdf')
                ->where('applications.0.paperwork_files.1.name', 'supporting.pdf'));

        foreach ([
            route('activity-applications.document', $application),
            route('activity-applications.document-file', [
                'application' => $application->id,
                'document' => $application->paperworkDocuments()->first()->id,
            ]),
        ] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
        }

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('activity-applications.document', $application))
            ->assertForbidden();
    }

    public function test_admin_review_queue_loads_submitted_applications_but_not_drafts(): void
    {
        Storage::fake('local');
        $application = ActivityApplication::create([
            'activity_name' => 'Application for Admin',
            'status' => 'pending',
        ]);
        $filePath = 'activity-proposals/paperwork.pdf';
        Storage::disk('local')->put($filePath, '%PDF-1.4 test paperwork');
        $document = $application->paperworkDocuments()->create([
            'original_name' => 'paperwork.pdf',
            'file_path' => $filePath,
        ]);
        ActivityApplication::create([
            'activity_name' => 'Private Draft',
            'status' => 'draft',
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin')
                ->has('applications', 1)
                ->where('applications.0.activity_name', 'Application for Admin')
                ->where(
                    'applications.0.paperwork_files.0.url',
                    route('admin.activity-applications.document-file', [
                        'application' => $application->id,
                        'document' => $document->id,
                    ]),
                ));

        $this->get(route('admin.activity-applications.document-file', [
            'application' => $application->id,
            'document' => $document->id,
        ]))->assertOk();
    }

    public function test_admin_dashboard_renders_analytics_separately_from_the_review_queue(): void
    {
        User::factory()->create([
            'role' => 'staff',
            'name' => 'Dashboard Staff',
            'email' => 'dashboard.staff@example.test',
        ]);
        Student::query()->create([
            'student_id' => 'KTR-DASH-001',
            'name' => 'Dashboard Student',
        ]);
        User::factory()->create([
            'role' => 'student',
            'student_id' => 'KTR-DASH-001',
            'account_status' => 'active',
        ]);
        ResidentialRecord::query()->create([
            'student_id' => 'KTR-DASH-001',
            'academic_session' => '2026/2027',
            'semester' => 1,
            'residential_status' => 'resident',
            'confirmed_at' => now(),
        ]);
        $syncTimestamp = now()->startOfSecond();
        DB::table('sync_logs')->insert([
            'source' => 'admin_residential_record_entry',
            'started_at' => $syncTimestamp,
            'completed_at' => $syncTimestamp,
            'result_counts' => json_encode(['received' => 1, 'created' => 1, 'updated' => 0]),
            'status' => 'completed',
            'created_at' => $syncTimestamp,
            'updated_at' => $syncTimestamp,
        ]);
        DB::table('sync_logs')->insert([
            'source' => 'admin_residential_record_entry',
            'started_at' => $syncTimestamp->copy()->addMinutes(10),
            'completed_at' => $syncTimestamp->copy()->addMinutes(10),
            'result_counts' => json_encode(['received' => 99, 'created' => 99, 'updated' => 0]),
            'status' => 'completed',
            'created_at' => $syncTimestamp->copy()->subMinute(),
            'updated_at' => $syncTimestamp->copy()->subMinute(),
        ]);
        DB::table('activity_logs')->insert([
            'user_id' => $this->admin->id,
            'action_type' => 'residential_record_received',
            'description' => 'Received resident residential record for KTR-DASH-001.',
            'logged_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('metrics.totalApplications', 0)
            ->where('metrics.totalStudentAccounts', 1)
            ->where('metrics.totalStaffAccounts', 1)
            ->where('metrics.activeStudentAccounts', 1)
            ->has('staffAccounts', 1)
            ->where('staffAccounts.0.name', 'Dashboard Staff')
            ->where('metrics.residentialRecords', 1)
            ->where('metrics.newResidents', 1)
            ->where('statusCounts.pending', 0)
            ->where('studentParticipationSummary.registrations', 0)
            ->where('recentActivity.0.action', 'Received resident residential record for KTR-DASH-001.')
            ->has('residentialSyncLog', 1)
            ->where('residentialSyncLog.0.result_counts.received', 1)
            ->where('residentialSyncLog.0.completed_at', $syncTimestamp->toIso8601String())
            ->where('metrics.latestResidentialSyncAt', $syncTimestamp->toIso8601String()));
    }

    public function test_admin_can_browse_paginated_residential_sync_history_by_creation_time(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $baseTime = now()->startOfSecond();

        foreach (range(1, 21) as $index) {
            $createdAt = $baseTime->copy()->addSeconds($index);
            DB::table('sync_logs')->insert([
                'source' => 'admin_residential_record_entry',
                'started_at' => $baseTime->copy()->subMinutes($index),
                'completed_at' => $baseTime->copy()->subMinutes($index),
                'result_counts' => json_encode(['received' => $index]),
                'status' => 'completed',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.residential-sync-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ResidentialSyncLogs')
                ->has('logs.data', 20)
                ->where('logs.total', 21)
                ->where('logs.data.0.result_counts.received', 21));

        $this->actingAs($admin)
            ->get(route('admin.residential-sync-logs.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.current_page', 2)
                ->where('logs.data.0.result_counts.received', 1));
    }

    public function test_admin_dashboard_shows_activity_from_the_last_three_days(): void
    {
        $baseTime = now()->startOfSecond();

        foreach (range(1, 7) as $index) {
            $loggedAt = $baseTime->copy()->addSeconds($index);
            DB::table('activity_logs')->insert([
                'action_type' => 'test_activity',
                'description' => "Activity {$index}",
                'logged_at' => $loggedAt,
                'created_at' => $loggedAt,
                'updated_at' => $loggedAt,
            ]);
        }

        $outsideRange = $baseTime->copy()->subDays(4);
        DB::table('activity_logs')->insert([
            'action_type' => 'test_activity',
            'description' => 'Old activity',
            'logged_at' => $outsideRange,
            'created_at' => $outsideRange,
            'updated_at' => $outsideRange,
        ]);

        $this->get(route('admin.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentActivity', 7)
                ->where('recentActivity.0.action', 'Activity 7')
                ->where('recentActivity.6.action', 'Activity 1'));
    }

    public function test_admin_dashboard_counts_staff_accounts_by_status(): void
    {
        User::factory()->create(['role' => 'staff', 'account_status' => 'active']);
        User::factory()->create(['role' => 'staff', 'account_status' => 'inactive']);
        User::factory()->create(['role' => 'staff', 'account_status' => 'deactivated']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.totalStaffAccounts', 3)
                ->where('metrics.activeStaffAccounts', 1)
                ->where('metrics.inactiveStaffAccounts', 1)
                ->where('metrics.deactivatedStaffAccounts', 1));
    }

    public function test_valid_application_is_saved_and_submitted_for_approval(): void
    {
        Storage::fake('local');
        Mail::fake();
        config(['mail.admin_address' => 'admin@example.test']);
        $felo = User::factory()->create();
        $startAt = now()->addDays(30)->setTime(8, 30);
        $endAt = $startAt->copy()->setTime(18, 0);

        $response = $this->actingAs($felo)->from('/')->post('/activity-applications', [
            'status' => 'pending',
            'activity_name' => 'KTR Sports Day',
            'director_name' => 'Afiq Rahman',
            'academic_year' => '2026/2027',
            'semester' => '1',
            'organization' => 'KTR Sports Club',
            'start_at' => $startAt->format('Y-m-d\TH:i'),
            'end_at' => $endAt->format('Y-m-d\TH:i'),
            'venue' => 'Dewan Sri Meranti',
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/example-sheet-id/edit',
            'remarks' => 'Bring reusable water bottles.',
            'latitude' => '1.5594000',
            'longitude' => '103.6382000',
            'committee_quota' => '25',
            'participant_quota' => '225',
            'merit_tier' => 'standard',
            'merit_notes' => 'Sports charter event.',
            'proposal_document' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('activity_applications', [
            'activity_name' => 'KTR Sports Day',
            'director_name' => 'Afiq Rahman',
            'organization' => 'KTR Sports Club',
            'status' => 'pending',
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/example-sheet-id/edit',
            'remarks' => 'Bring reusable water bottles.',
            'felo_id' => $felo->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'latitude' => '1.5594000',
            'longitude' => '103.6382000',
            'participant_quota' => 225,
        ]);

        $application = ActivityApplication::query()->firstOrFail();
        $this->assertNotNull($application->proposal_document_path);
        Storage::disk('local')->assertExists($application->proposal_document_path);
        Mail::assertSent(\App\Mail\ActivityApplicationSubmitted::class, fn ($mail) =>
            $mail->application->is($application)
            && str_contains($mail->render(), 'KTR Sports Day'));
    }

    public function test_incomplete_application_can_be_saved_as_a_draft(): void
    {
        $endAt = now()->addDays(30)->setTime(18, 0);

        $response = $this->from('/')->post('/activity-applications', [
            'status' => 'draft',
            'activity_name' => 'Early idea',
            'end_at' => $endAt->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('activity_applications', [
            'activity_name' => 'Early idea',
            'end_at' => $endAt->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
    }

    public function test_felo_can_resubmit_an_owned_rejected_application(): void
    {
        $felo = User::factory()->create();
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Rejected activity',
            'status' => 'rejected',
            'review_notes' => 'Please confirm the venue.',
        ]);

        $this->actingAs($felo)
            ->patch("/activity-applications/{$application->id}", [
                'status' => 'pending',
                'activity_name' => 'Amended activity',
                'director_name' => 'Afiq Rahman',
                'academic_year' => '2026/2027',
                'semester' => '1',
                'organization' => 'KTR Sports Club',
                'start_at' => now()->addDays(30)->format('Y-m-d\TH:i'),
                'end_at' => now()->addDays(31)->format('Y-m-d\TH:i'),
                'venue' => 'Dewan Sri Meranti',
                'latitude' => '1.5594000',
                'longitude' => '103.6382000',
                'committee_quota' => '25',
                'participant_quota' => '225',
                'merit_tier' => 'standard',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'activity_name' => 'Amended activity',
            'status' => 'pending',
            'review_notes' => null,
        ]);
    }

    public function test_felo_can_edit_an_owned_draft_application(): void
    {
        $felo = User::factory()->create();
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Original draft',
            'status' => 'draft',
        ]);

        $this->actingAs($felo)
            ->patch("/activity-applications/{$application->id}", [
                'status' => 'draft',
                'activity_name' => 'Updated draft',
                'director_name' => 'Afiq Rahman',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'activity_name' => 'Updated draft',
            'director_name' => 'Afiq Rahman',
            'status' => 'draft',
        ]);
    }

    public function test_felo_cannot_edit_another_felos_application(): void
    {
        $applicationOwner = User::factory()->create();
        $anotherFelo = User::factory()->create();
        $application = ActivityApplication::create([
            'felo_id' => $applicationOwner->id,
            'activity_name' => 'Private draft',
            'status' => 'draft',
        ]);

        $this->actingAs($anotherFelo)
            ->patch("/activity-applications/{$application->id}", [
                'status' => 'draft',
            ])
            ->assertForbidden();
    }

    public function test_staff_delete_endpoint_is_unavailable(): void
    {
        Storage::fake('local');
        $felo = User::factory()->create();
        $path = 'activity-proposals/delete-me.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test proposal');
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Application that must be retained',
            'proposal_document_path' => $path,
            'status' => 'draft',
        ]);

        $this->actingAs($felo)
            ->delete("/activity-applications/{$application->id}")
            ->assertStatus(405);

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'deleted_at' => null,
        ]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_admin_can_soft_delete_and_retain_application_paperwork(): void
    {
        Storage::fake('local');
        $path = 'activity-proposals/admin-delete-me.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test proposal');
        $application = ActivityApplication::create([
            'activity_name' => 'Application to archive',
            'proposal_document_path' => $path,
            'status' => 'rejected',
        ]);

        $this->delete("/admin/activity-applications/{$application->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('activity_applications', ['id' => $application->id]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_admin_cannot_delete_an_application_that_is_not_rejected(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Pending application',
            'status' => 'pending',
        ]);

        $this->delete("/admin/activity-applications/{$application->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'status' => 'pending',
            'deleted_at' => null,
        ]);
    }

    public function test_proposal_pdf_is_saved_with_the_application(): void
    {
        Storage::fake('local');

        $this->from('/')->post('/activity-applications', [
            'status' => 'draft',
            'activity_name' => 'Draft with proposal',
            'proposal_document' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/');

        $application = ActivityApplication::query()->firstOrFail();

        $this->assertNotNull($application->proposal_document_path);
        Storage::disk('local')->assertExists($application->proposal_document_path);
    }

    public function test_application_can_store_up_to_three_paperwork_pdfs(): void
    {
        Storage::fake('local');

        $this->from('/')->post('/activity-applications', [
            'status' => 'draft',
            'activity_name' => 'Draft with multiple paperwork files',
            'proposal_documents' => [
                UploadedFile::fake()->create('approval.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('budget.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('schedule.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect('/');

        $application = ActivityApplication::query()->firstOrFail();
        $documents = $application->paperworkDocuments;

        $this->assertCount(3, $documents);
        foreach ($documents as $document) {
            Storage::disk('local')->assertExists($document->file_path);
        }
    }

    public function test_application_rejects_more_than_three_paperwork_pdfs(): void
    {
        Storage::fake('local');

        $this->from('/')->post('/activity-applications', [
            'status' => 'draft',
            'proposal_documents' => [
                UploadedFile::fake()->create('one.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('two.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('three.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('four.pdf', 100, 'application/pdf'),
            ],
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('proposal_documents');

        $this->assertDatabaseCount('activity_applications', 0);
    }

    public function test_pending_application_can_be_submitted_without_a_proposal_pdf(): void
    {
        $startAt = now()->addDays(30)->setTime(8, 30);
        $endAt = $startAt->copy()->setTime(18, 0);

        $this->from('/')->post('/activity-applications', [
            'status' => 'pending',
            'activity_name' => 'KTR Sports Day',
            'director_name' => 'Afiq Rahman',
            'academic_year' => '2026/2027',
            'semester' => '1',
            'organization' => 'KTR Sports Club',
            'start_at' => $startAt->format('Y-m-d\TH:i'),
            'end_at' => $endAt->format('Y-m-d\TH:i'),
            'venue' => 'Dewan Sri Meranti',
            'latitude' => '1.5594000',
            'longitude' => '103.6382000',
            'committee_quota' => '25',
            'participant_quota' => '225',
            'merit_tier' => 'standard',
        ])
            ->assertRedirect('/');

        $application = ActivityApplication::query()->firstOrFail();
        $this->assertNull($application->proposal_document_path);
    }

    public function test_admin_can_view_an_uploaded_proposal_pdf(): void
    {
        Storage::fake('local');
        $path = 'activity-proposals/proposal.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test proposal');
        $application = ActivityApplication::create([
            'activity_name' => 'Application with PDF',
            'proposal_document_path' => $path,
            'status' => 'pending',
        ]);

        $this->get("/admin/activity-applications/{$application->id}/document")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=proposal.pdf');
    }

    public function test_pending_application_requires_all_required_fields(): void
    {
        $this->from('/')
            ->post('/activity-applications', [
                'status' => 'pending',
                'google_sheet_url' => 'https://example.com/student-data',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors([
                'activity_name',
                'director_name',
                'academic_year',
                'semester',
                'organization',
                'participant_quota',
                'google_sheet_url',
                'start_at',
                'end_at',
                'venue',
                'latitude',
                'longitude',
            ]);

        $this->assertDatabaseCount('activity_applications', 0);
    }

    public function test_application_dates_cannot_be_before_today_or_the_start_date(): void
    {
        $yesterday = now()->subDay()->format('Y-m-d\TH:i');
        $tomorrow = now()->addDay()->setTime(8, 0);

        $this->from('/')
            ->post('/activity-applications', [
                'status' => 'draft',
                'start_at' => $yesterday,
                'end_at' => $yesterday,
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['start_at', 'end_at']);

        $this->from('/')
            ->post('/activity-applications', [
                'status' => 'draft',
                'start_at' => $tomorrow->format('Y-m-d\TH:i'),
                'end_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('end_at');

        $this->from('/')
            ->post('/activity-applications', [
                'status' => 'draft',
                'start_at' => $tomorrow->format('Y-m-d\TH:i'),
                'end_at' => $tomorrow->copy()->setTime(7, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('end_at');

        $this->assertDatabaseCount('activity_applications', 0);
    }

    public function test_pending_application_rejects_non_pdf_proposals(): void
    {
        $startAt = now()->addDays(30)->setTime(8, 30);
        $endAt = $startAt->copy()->setTime(18, 0);

        $this->from('/')->post('/activity-applications', [
            'status' => 'pending',
            'activity_name' => 'KTR Sports Day',
            'director_name' => 'Afiq Rahman',
            'organization' => 'KTR Sports Club',
            'start_at' => $startAt->format('Y-m-d\TH:i'),
            'end_at' => $endAt->format('Y-m-d\TH:i'),
            'venue' => 'Dewan Sri Meranti',
            'latitude' => '1.5594000',
            'longitude' => '103.6382000',
            'committee_quota' => '25',
            'participant_quota' => '225',
            'merit_tier' => 'standard',
            'proposal_document' => UploadedFile::fake()->create('proposal.txt', 100, 'text/plain'),
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('proposal_document');

        $this->assertDatabaseCount('activity_applications', 0);
    }

    public function test_admin_can_approve_a_pending_application(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Activity to approve',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'status' => 'approved',
        ]);
    }

    public function test_admin_approval_emails_the_submitting_staff_member(): void
    {
        Mail::fake();
        $felo = User::factory()->create(['email' => 'dummy-staff@example.test']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Activity to approve',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'approved',
        ])->assertRedirect();

        Mail::assertSent(ActivityApplicationDecision::class, fn ($mail) =>
            $mail->application->is($application)
            && $mail->hasTo($felo->email)
            && str_contains($mail->render(), 'has been approved'));
    }

    public function test_admin_rejection_emails_the_submitting_staff_member_with_the_reason(): void
    {
        Mail::fake();
        $felo = User::factory()->create(['email' => 'dummy-staff@example.test']);
        $application = ActivityApplication::create([
            'felo_id' => $felo->id,
            'activity_name' => 'Activity to reject',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'rejected',
            'review_notes' => 'Please confirm the venue.',
        ])->assertRedirect();

        Mail::assertSent(ActivityApplicationDecision::class, fn ($mail) =>
            $mail->application->is($application)
            && $mail->hasTo($felo->email)
            && str_contains($mail->render(), 'has been rejected')
            && str_contains($mail->render(), 'Please confirm the venue.'));
    }

    public function test_admin_reports_when_a_decision_cannot_be_emailed_to_an_unlinked_applicant(): void
    {
        Mail::fake();
        config(['mail.admin_address' => null]);
        $application = ActivityApplication::create([
            'activity_name' => 'Application without an account',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'approved',
        ])
            ->assertRedirect()
            ->assertSessionHas('notificationWarning');

        Mail::assertNothingSent();
    }

    public function test_admin_email_is_used_when_an_application_has_no_linked_applicant(): void
    {
        Mail::fake();
        config(['mail.admin_address' => 'admin@example.test']);
        $application = ActivityApplication::create([
            'activity_name' => 'Application without an account',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'approved',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Application decision saved and notification sent to the configured admin email.');

        Mail::assertSent(ActivityApplicationDecision::class, fn ($mail) =>
            $mail->application->is($application)
            && $mail->hasTo('admin@example.test')
            && str_contains($mail->render(), 'View applications'));
    }

    public function test_admin_cannot_edit_application_details(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Read-only application',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}/details", [
            'activity_name' => 'Changed by admin',
        ])->assertNotFound();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'activity_name' => 'Read-only application',
        ]);
    }

    public function test_admin_rejection_saves_a_required_review_note(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Activity to reject',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'rejected',
            'review_notes' => 'Please provide a confirmed venue booking.',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'status' => 'rejected',
            'review_notes' => 'Please provide a confirmed venue booking.',
        ]);
    }

    public function test_admin_can_reject_with_a_short_review_note(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Activity with a short rejection reason',
            'status' => 'pending',
        ]);

        $this->patch("/admin/activity-applications/{$application->id}", [
            'status' => 'rejected',
            'review_notes' => 'Fix venue',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'status' => 'rejected',
            'review_notes' => 'Fix venue',
        ]);
    }

    public function test_admin_cannot_reject_without_review_notes(): void
    {
        $application = ActivityApplication::create([
            'activity_name' => 'Activity missing a review note',
            'status' => 'pending',
        ]);

        $this->from('/admin')
            ->patch("/admin/activity-applications/{$application->id}", [
                'status' => 'rejected',
            ])
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('review_notes');

        $this->assertDatabaseHas('activity_applications', [
            'id' => $application->id,
            'status' => 'pending',
        ]);
    }
}
