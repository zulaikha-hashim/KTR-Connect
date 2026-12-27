<?php

namespace Tests\Feature;

use App\Models\HostelStudentProfile;
use App\Models\Student;
use App\Models\User;
use App\Services\Hostel\MockStudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HostelStudentAccountImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_links_existing_student_accounts_and_creates_missing_accounts_from_student_records(): void
    {
        Notification::fake();
        $importer = app(MockStudentImportService::class);
        $preview = $importer->preview();
        $this->assertNotEmpty($preview['students']);
        $this->assertGreaterThan(1, count($preview['students']));

        foreach ($preview['students'] as $index => $student) {
            $email = sprintf('student-%d@example.test', $index + 1);
            Student::query()->create([
                'student_id' => $student['matric_number'],
                'name' => $student['full_name'],
                'email' => $email,
            ]);

            if ($index === 0) {
                User::factory()->create([
                    'name' => $student['full_name'],
                    'email' => $email,
                    'password' => 'existing-account-password',
                    'role' => 'student',
                    'student_id' => $student['matric_number'],
                    'account_status' => 'active',
                ]);
            } elseif ($index === 1) {
                $legacyUser = User::factory()->create([
                    'name' => $student['full_name'],
                    'email' => strtolower($student['matric_number']) . '@mock-utmdigital.example.invalid',
                    'role' => 'staff',
                    'account_status' => 'active',
                ]);
                HostelStudentProfile::query()->create([
                    'user_id' => $legacyUser->id,
                    'matric_number' => $student['matric_number'],
                    'faculty' => $student['faculty'],
                    'gender' => $student['gender'],
                    'source' => 'mock_utmdigital',
                ]);
            }
        }

        $result = $importer->import($preview['hash']);

        $this->assertSame(count($preview['students']), $result['total']);
        $this->assertSame(count($preview['students']), User::query()->where('role', 'student')->count());
        $this->assertSame(count($preview['students']), HostelStudentProfile::query()->count());
        $this->assertSame(0, User::query()->where('email', 'like', '%@mock-utmdigital.example.invalid')->count());

        $profiles = HostelStudentProfile::query()->with('user')->get();
        foreach ($profiles as $profile) {
            $this->assertSame($profile->matric_number, $profile->user->student_id);
            $this->assertSame('student', $profile->user->role);
        }

        $existingAccount = User::query()->where('student_id', $preview['students'][0]['matric_number'])->firstOrFail();
        $this->assertSame('student-1@example.test', $existingAccount->email);
        $this->assertTrue(password_verify('existing-account-password', $existingAccount->password));
        Notification::assertNotSentTo($existingAccount, ResetPassword::class);

        $legacyAccount = User::query()->where('student_id', $preview['students'][1]['matric_number'])->firstOrFail();
        $this->assertSame('student', $legacyAccount->role);
        $this->assertSame('student-2@example.test', $legacyAccount->email);
        Notification::assertSentTo($legacyAccount, ResetPassword::class);

        $newAccount = User::query()->where('student_id', $preview['students'][2]['matric_number'])->firstOrFail();
        Notification::assertSentTo($newAccount, ResetPassword::class);
    }

    public function test_import_requires_an_existing_student_record_before_creating_an_account(): void
    {
        $importer = app(MockStudentImportService::class);
        $preview = $importer->preview();

        try {
            $importer->import($preview['hash']);
            $this->fail('Import should reject roster entries without a student database record.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('simulation', $exception->errors());
        }

        $this->assertSame(0, User::query()->where('role', 'student')->count());
        $this->assertSame(0, HostelStudentProfile::query()->count());
    }
}
