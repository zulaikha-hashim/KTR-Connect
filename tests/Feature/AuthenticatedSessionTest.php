<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AcademicSession;
use App\Models\ActivityApplication;
use App\Models\StudentParticipation;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
                ->has('recentApplications', 1));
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
        $student = User::factory()->create(['role' => 'student']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Student/Dashboard'));

        $this->actingAs($staff)
            ->get(route('student.dashboard'))
            ->assertForbidden();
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
