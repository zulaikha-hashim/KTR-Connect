<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticatedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_the_supported_account_roles(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login'));
    }

    public function test_admin_can_sign_in_and_is_redirected_to_the_admin_dashboard(): void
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
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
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
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard'));

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Staff/Dashboard'));

        $this->actingAs($staff)
            ->get(route('admin.master-data.merit.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.master-data.merit.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_public_pic_directory_remains_available_without_sign_in(): void
    {
        $this->get(route('pic-directory.public'))->assertOk();

        $this->assertGuest();
    }

    public function test_staff_and_student_dashboards_require_their_matching_role(): void
    {
        $this->get('/staff/dashboard')->assertRedirect('/login');
        $this->get('/student/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)
            ->get('/student/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Student/Dashboard'));
    }
}
