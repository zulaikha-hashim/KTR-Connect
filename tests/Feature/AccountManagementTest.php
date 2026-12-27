<?php

namespace Tests\Feature;

use App\Models\AccountStatusHistory;
use App\Models\ResidentialRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_staff_account_and_send_password_setup_email(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.accounts.staff.store'), [
                'name' => '  Staff Example  ',
                'email' => 'STAFF.EXAMPLE@EXAMPLE.TEST',
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('authStatus', 'Staff account created and password setup email sent.');

        $staff = User::query()->where('email', 'staff.example@example.test')->firstOrFail();
        $this->assertSame('Staff Example', $staff->name);
        $this->assertSame('staff', $staff->role);
        $this->assertSame('active', $staff->account_status);
        $this->assertNull($staff->student_id);
        $this->assertNotSame('password', $staff->password);
        Notification::assertSentTo($staff, ResetPassword::class);

        $this->from(route('admin.accounts.index'))
            ->post(route('admin.accounts.staff.store'), [
                'name' => 'Duplicate Staff',
                'email' => 'staff.example@example.test',
            ])
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors('email');

        $this->actingAs($staff)
            ->post(route('admin.accounts.staff.store'), [
                'name' => 'Another Staff',
                'email' => 'another.staff@example.test',
            ])
            ->assertForbidden();

        $this->assertSame(1, User::query()->where('role', 'staff')->count());
    }

    public function test_admin_can_view_and_filter_student_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR001');

        foreach (range(1, 5) as $index) {
            AccountStatusHistory::query()->create([
                'user_id' => $student->id,
                'previous_status' => 'inactive',
                'new_status' => 'active',
                'reason' => "Audit reason {$index}",
                'effective_at' => now()->addSeconds($index),
                'changed_by' => $admin->id,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 1)
                ->where('accounts.data', [])
                ->has('recentChanges', 3)
                ->where('recentChanges.0.reason', 'Audit reason 5'));

        $this->actingAs($admin)
            ->get(route('admin.accounts.index', ['search' => 'KTR001', 'status' => 'active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AccountManagement')
                ->where('summary.total', 1)
                ->where('accounts.data.0.student_id', 'KTR001')
                ->where('accounts.data.0.account_status', 'active'));

        $this->actingAs($admin)
            ->get(route('admin.accounts.index', ['search' => $student->name]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.data', []));

        $this->actingAs($admin)
            ->get(route('admin.accounts.index', ['search' => 'KTR']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.data', []));

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('admin.accounts.index'))
            ->assertForbidden();

        $this->assertSame('KTR001', $student->student_id);
    }

    public function test_confirmed_resident_record_creates_student_account_and_sends_setup_email(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.accounts.residential-records.store'), $this->residentRecord('KTR100'))
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('authStatus', 'Student account created and password setup email sent.');

        $student = User::query()->where('student_id', 'KTR100')->firstOrFail();
        $record = ResidentialRecord::query()->where('student_id', 'KTR100')->firstOrFail();

        $this->assertSame('student', $student->role);
        $this->assertSame('active', $student->account_status);
        $this->assertDatabaseHas('students', [
            'student_id' => 'KTR100',
            'gender' => 'female',
            'ic_number' => '900101-01-1234',
        ]);
        $this->assertFalse(Hash::needsRehash($student->password));
        $this->assertDatabaseHas('account_status_history', [
            'user_id' => $student->id,
            'new_status' => 'active',
            'residential_record_id' => $record->id,
        ]);
        $this->assertDatabaseHas('sync_logs', [
            'source' => 'admin_residential_record_entry',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'residential_record_received',
        ]);
        Notification::assertSentTo($student, ResetPassword::class);
    }

    public function test_only_two_consecutive_completed_non_resident_semesters_deactivate_an_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR200');
        $firstSemester = $this->nonResidentRecord('KTR200', '2025/2026', 1);
        $secondSemester = $this->nonResidentRecord('KTR200', '2025/2026', 2);

        $this->actingAs($admin)
            ->post(route('admin.accounts.residential-records.store'), $firstSemester)
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('active', $student->account_status);
        $this->assertDatabaseMissing('account_status_history', [
            'user_id' => $student->id,
            'new_status' => 'deactivated',
        ]);

        $this->post(route('admin.accounts.residential-records.store'), $secondSemester)
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('deactivated', $student->account_status);
        $this->assertDatabaseHas('account_status_history', [
            'user_id' => $student->id,
            'new_status' => 'deactivated',
            'residential_record_id' => ResidentialRecord::query()
                ->where('student_id', 'KTR200')
                ->where('semester', 2)
                ->value('id'),
        ]);

        $this->post('/login', [
            'role' => 'student',
            'email' => $student->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_incomplete_or_non_consecutive_records_do_not_deactivate_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR300');

        $this->actingAs($admin)
            ->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR300', '2025/2026', 1))
            ->assertRedirect();
        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR300', '2025/2026', 2, false))
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('active', $student->account_status);
        $this->assertSame(2, ResidentialRecord::query()->where('student_id', 'KTR300')->count());

        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR300', '2026/2027', 1))
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('active', $student->account_status);
        $this->assertDatabaseMissing('account_status_history', [
            'user_id' => $student->id,
            'new_status' => 'deactivated',
        ]);
    }

    public function test_duplicate_semester_updates_one_record_and_resident_placement_reactivates_same_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR400');
        $meritActivityId = DB::table('activities')->insertGetId([
            'activity_name' => 'Existing merit activity',
            'category' => 'Leadership',
            'activity_date' => now()->toDateString(),
            'organiser' => 'KTR',
            'merit_point_rule' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('merit_records')->insert([
            'student_id' => 'KTR400',
            'activity_id' => $meritActivityId,
            'points' => 5,
            'status' => 'approved',
            'award_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR400', '2025/2026', 1))
            ->assertRedirect();
        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR400', '2025/2026', 1))
            ->assertRedirect();
        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR400', '2025/2026', 2))
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('deactivated', $student->account_status);
        $this->assertSame(2, ResidentialRecord::query()->where('student_id', 'KTR400')->count());

        $resident = $this->residentRecord('KTR400');
        $resident['academic_session'] = '2026/2027';
        $resident['semester'] = 1;
        $this->post(route('admin.accounts.residential-records.store'), $resident)->assertRedirect();

        $student->refresh();
        $this->assertSame('active', $student->account_status);
        $this->assertSame(1, User::query()->where('student_id', 'KTR400')->count());
        $this->assertDatabaseHas('merit_records', [
            'student_id' => 'KTR400',
            'activity_id' => $meritActivityId,
        ]);
        $this->assertSame(3, ResidentialRecord::query()->where('student_id', 'KTR400')->count());
        $this->assertSame(2, AccountStatusHistory::query()->where('user_id', $student->id)->count());
    }

    public function test_late_residential_records_do_not_override_a_newer_confirmed_resident_record(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR450');
        $resident = $this->residentRecord('KTR450');
        $resident['academic_session'] = '2026/2027';

        $this->actingAs($admin)
            ->post(route('admin.accounts.residential-records.store'), $resident)
            ->assertRedirect();
        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR450', '2025/2026', 1))
            ->assertRedirect();
        $this->post(route('admin.accounts.residential-records.store'), $this->nonResidentRecord('KTR450', '2025/2026', 2))
            ->assertRedirect();

        $this->assertSame('active', $student->fresh()->account_status);
        $this->assertDatabaseMissing('account_status_history', [
            'user_id' => $student->id,
            'new_status' => 'deactivated',
        ]);
    }

    public function test_manual_status_correction_requires_a_reason_and_records_the_actor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudentAccount('KTR500');

        $this->actingAs($admin)
            ->patch(route('admin.accounts.status.update', $student), ['status' => 'deactivated'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('active', $student->fresh()->account_status);

        $this->patch(route('admin.accounts.status.update', $student), [
            'status' => 'deactivated',
            'reason' => 'College administration correction',
        ])->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('account_status_history', [
            'user_id' => $student->id,
            'previous_status' => 'active',
            'new_status' => 'deactivated',
            'reason' => 'College administration correction',
            'changed_by' => $admin->id,
            'residential_record_id' => null,
        ]);
    }

    public function test_password_setup_link_can_reset_a_new_student_password(): void
    {
        Notification::fake();
        $student = $this->createStudentAccount('KTR600');

        $this->post('/forgot-password', ['email' => $student->email])
            ->assertRedirect()
            ->assertSessionHas('authStatus');

        $token = null;
        Notification::assertSentTo($student, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $student->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-secure-password', $student->fresh()->password));
    }

    private function createStudentAccount(string $studentId): User
    {
        Student::query()->create([
            'student_id' => $studentId,
            'name' => 'Student Example',
            'email' => strtolower($studentId) . '@example.test',
            'gender' => 'female',
            'ic_number' => '900101-01-1234',
            'programme' => 'Computer Science',
        ]);

        return User::factory()->create([
            'name' => 'Student Example',
            'email' => strtolower($studentId) . '@example.test',
            'role' => 'student',
            'student_id' => $studentId,
            'account_status' => 'active',
        ]);
    }

    private function residentRecord(string $studentId): array
    {
        return [
            'student_id' => $studentId,
            'name' => 'Student Example',
            'email' => strtolower($studentId) . '@example.test',
            'gender' => 'female',
            'ic_number' => '900101-01-1234',
            'programme' => 'Computer Science',
            'academic_session' => '2025/2026',
            'semester' => 1,
            'residential_status' => 'resident',
            'placement_start_date' => '2025-09-01',
            'placement_end_date' => '2026-01-31',
            'source_reference' => 'KTR-SYNC-001',
        ];
    }

    private function nonResidentRecord(
        string $studentId,
        string $academicSession,
        int $semester,
        bool $completed = true,
    ): array {
        return [
            'student_id' => $studentId,
            'name' => 'Student Example',
            'gender' => 'female',
            'ic_number' => '900101-01-1234',
            'academic_session' => $academicSession,
            'semester' => $semester,
            'residential_status' => 'non_resident',
            'semester_completed_at' => $completed ? now()->subDays(1)->toDateString() : null,
            'source_reference' => 'KTR-SYNC-002',
        ];
    }
}
