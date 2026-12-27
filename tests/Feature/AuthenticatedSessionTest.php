<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AcademicSession;
use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\ResidentialRecord;
use App\Models\Student;
use App\Models\StudentParticipation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticatedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_to_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_admin_can_sign_in_and_is_redirected_to_admin_home(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => 'correct-horse-battery-staple',
        ]);

        $this->post('/login', [
            'role' => 'admin',
            'email' => strtoupper($admin->email),
            'password' => 'correct-horse-battery-staple',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('authStatus', 'Successfully logged in.');

        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('authStatus', 'Successfully logged in.'));
    }

    public function test_staff_sign_in_redirects_to_the_staff_dashboard(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'password' => 'correct-horse-battery-staple',
        ]);

        $this->post('/login', [
            'role' => 'staff',
            'email' => $staff->email,
            'password' => 'correct-horse-battery-staple',
        ])
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('authStatus', 'Successfully logged in.');

        $this->assertAuthenticatedAs($staff);
    }

    public function test_staff_dashboard_displays_their_application_and_participation_totals(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        ActivityApplication::create([
            'felo_id' => $staff->id,
            'activity_name' => 'My activity',
            'status' => 'pending',
        ]);
        ActivityApplication::create([
            'activity_name' => 'Another staff activity',
            'status' => 'approved',
        ]);
        $session = AcademicSession::create([
            'name' => 'Sem 1, 2026/2027',
            'is_current' => true,
        ]);
        StudentParticipation::create([
            'academic_session_id' => $session->id,
            'matric_number' => 'A12345',
            'student_name' => 'Student Example',
            'activity_name' => 'My activity',
            'activity_date' => '2026-12-01',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Staff/Dashboard')
                ->where('metrics.totalApplications', 1)
                ->where('metrics.pendingApplications', 1)
                ->where('metrics.approvedActivities', 0)
                ->where('metrics.participationRecords', 1)
                ->where('applicationStatusCounts.pending', 1)
                ->has('recentApplications.data', 1));
    }

    public function test_staff_dashboard_ranks_current_residents_by_combined_merit_and_lists_all_residents(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $session = AcademicSession::create([
            'name' => 'Sem 1, 2026/2027',
            'is_current' => true,
        ]);
        $timestamp = now();

        foreach (range(1, 6) as $index) {
            $studentId = sprintf('RES%03d', $index);
            Student::query()->create([
                'student_id' => $studentId,
                'name' => "Resident {$index}",
            ]);
            ResidentialRecord::query()->create([
                'student_id' => $studentId,
                'academic_session' => '2026/2027',
                'semester' => 1,
                'residential_status' => 'resident',
            ]);
            DB::table('student_participations')->insert([
                'academic_session_id' => $session->id,
                'matric_number' => $studentId,
                'student_name' => "Resident {$index}",
                'activity_name' => "Activity {$index}",
                'activity_date' => '2026-12-01',
                'assigned_points' => (7 - $index) * 20,
                'awarded_points' => 0,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        DB::table('student_committee_positions')->insert([
            'academic_session_id' => $session->id,
            'matric_number' => 'RES001',
            'student_name' => 'Resident 1',
            'activity_name' => 'Committee activity',
            'position' => 'AJK',
            'activity_date' => '2026-12-02',
            'assigned_points' => 5,
            'awarded_points' => 10,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        Student::query()->create([
            'student_id' => 'FORMER001',
            'name' => 'Former Resident',
        ]);
        ResidentialRecord::query()->create([
            'student_id' => 'FORMER001',
            'academic_session' => '2025/2026',
            'semester' => 2,
            'residential_status' => 'resident',
        ]);
        ResidentialRecord::query()->create([
            'student_id' => 'FORMER001',
            'academic_session' => '2026/2027',
            'semester' => 1,
            'residential_status' => 'non_resident',
        ]);
        DB::table('student_participations')->insert([
            'academic_session_id' => $session->id,
            'matric_number' => 'FORMER001',
            'student_name' => 'Former Resident',
            'activity_name' => 'Former resident activity',
            'activity_date' => '2026-12-03',
            'assigned_points' => 999,
            'awarded_points' => 0,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('topMeritStudents', 5)
                ->where('topMeritStudents.0.student_name', 'Resident 1')
                ->where('topMeritStudents.0.total_merit', 135)
                ->where('topMeritStudents.4.student_name', 'Resident 5'));

        $this->actingAs($staff)
            ->get(route('staff.student-merit.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Staff/MeritLeaderboard')
                ->has('students.data', 6)
                ->where('students.total', 6)
                ->where('students.data.5.student_name', 'Resident 6'));
    }

    public function test_staff_dashboard_paginates_only_their_recent_applications(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        foreach (range(1, 6) as $index) {
            ActivityApplication::create([
                'felo_id' => $staff->id,
                'activity_name' => "Staff proposal {$index}",
                'status' => 'pending',
            ]);
        }

        ActivityApplication::create([
            'activity_name' => 'Another staff proposal',
            'status' => 'approved',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentApplications.data', 5)
                ->where('recentApplications.total', 6)
                ->where('recentApplications.current_page', 1));

        $this->actingAs($staff)
            ->get(route('staff.dashboard', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentApplications.data', 1)
                ->where('recentApplications.current_page', 2)
                ->where('recentApplications.data.0.activity_name', 'Staff proposal 1'));
    }

    public function test_staff_can_open_participation_records(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('staff.participation.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('StudentParticipation'));
    }

    public function test_selecting_a_different_role_does_not_grant_access(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'password' => 'correct-horse-battery-staple',
        ]);

        $this->from('/login')->post('/login', [
            'role' => 'admin',
            'email' => $staff->email,
            'password' => 'correct-horse-battery-staple',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_routes_are_forbidden_to_staff_and_students(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($staff)
            ->get(route('admin.master-data.merit.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.master-data.merit.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('staff'))
            ->assertOk();
    }

    public function test_student_dashboard_is_only_available_to_student_accounts(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'account_status' => 'active',
        ]);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Student/Dashboard'));

        $this->actingAs($staff)
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }

    public function test_student_dashboard_shows_activities_matching_their_matric_number(): void
    {
        Student::query()->create([
            'student_id' => 'A23CS0001',
            'name' => 'Student Example',
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'student_id' => 'A23CS0001',
            'account_status' => 'active',
        ]);
        $matchedActivity = ActivityApplication::create([
            'activity_name' => 'Matched Activity',
            'status' => 'approved',
        ]);
        $otherActivity = ActivityApplication::create([
            'activity_name' => 'Other Student Activity',
            'status' => 'approved',
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $matchedActivity->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'a23cs0001',
            'student_name' => 'Student Example',
            'role' => 'Participant',
            'merit_allocation' => 12,
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $otherActivity->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0002',
            'student_name' => 'Another Student',
            'role' => 'Participant',
            'merit_allocation' => 10,
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard')
                ->has('activities', 1)
                ->where('activities.0.activity_name', 'Matched Activity')
                ->where('activities.0.participation_role', 'Participant')
                ->where('activities.0.merit_allocation', 12));
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('authStatus', 'Successfully logged out.');

        $this->assertGuest();

        $this->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('authStatus', 'Successfully logged out.'));
    }

    public function test_public_pic_directory_remains_available_to_guests(): void
    {
        $this->get(route('pic-directory.public'))->assertOk();

        $this->assertGuest();
    }
}
