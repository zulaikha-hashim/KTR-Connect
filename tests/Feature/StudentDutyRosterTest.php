<?php

namespace Tests\Feature;

use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\FellowDutyRosterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentDutyRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_the_fellow_assigned_for_the_current_date(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $fellow = $this->createFellow('duty-current@example.test', 'Current Duty Fellow');
        $this->createRoster($fellow, 13, '2026-12-02', '2026-12-08');
        $this->travelTo(Carbon::parse('2026-12-07'));

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/DutyRoster')
                ->where('currentAssignment.academic_week', 13)
                ->where('currentAssignment.fellow.name', 'Current Duty Fellow')
                ->where('currentAssignment.fellow.email', 'duty-current@example.test')
                ->where('currentAssignment.contact_authorized', true)
                ->where('semesterRoster.0.is_current', true));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.academic_week', 13)
                ->where('currentDuty.fellow.name', 'Current Duty Fellow'));
    }

    public function test_assignment_changes_when_the_current_date_changes(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $firstFellow = $this->createFellow('duty-week-one@example.test', 'Week One Fellow');
        $secondFellow = $this->createFellow('duty-week-two@example.test', 'Week Two Fellow');
        $this->createRoster($firstFellow, 1, '2026-09-09', '2026-09-15');
        $this->createRoster($secondFellow, 2, '2026-09-16', '2026-09-22');

        $this->travelTo(Carbon::parse('2026-09-10'));
        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentAssignment.academic_week', 1)
                ->where('currentAssignment.fellow.name', 'Week One Fellow'));

        $this->travelTo(Carbon::parse('2026-09-17'));
        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentAssignment.academic_week', 2)
                ->where('currentAssignment.fellow.name', 'Week Two Fellow'));
    }

    public function test_contact_details_are_omitted_when_student_display_is_not_authorized(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $fellow = $this->createFellow('duty-private@example.test', 'Private Duty Fellow');
        $this->createRoster($fellow, 1, '2026-09-09', '2026-09-15', false);
        $this->travelTo(Carbon::parse('2026-09-10'));

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentAssignment.contact_authorized', false)
                ->missing('currentAssignment.fellow.email')
                ->missing('currentAssignment.fellow.phone')
                ->missing('currentAssignment.fellow.whatsapp')
                ->missing('currentAssignment.emergency_hotline'));
    }

    public function test_empty_state_is_returned_when_no_current_week_assignment_exists(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->travelTo(Carbon::parse('2026-12-07'));

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/DutyRoster')
                ->where('currentAssignment', null)
                ->has('semesterRoster', 0));
    }

    public function test_seeder_creates_a_repeatable_fourteen_week_semester(): void
    {
        $this->seed(FellowDutyRosterSeeder::class);
        $this->seed(FellowDutyRosterSeeder::class);

        $this->assertSame(
            14,
            FellowDutyRoster::query()
                ->where('semester_label', 'Semester 1, 2026/2027')
                ->count(),
        );
        $this->assertDatabaseHas('fellow_duty_rosters', [
            'semester_label' => 'Semester 1, 2026/2027',
            'academic_week' => 14,
            'week_start_date' => '2026-12-09',
            'week_end_date' => '2026-12-15',
        ]);
    }

    private function createFellow(string $email, string $name): PicDirectory
    {
        return PicDirectory::create([
            'photo_path' => '',
            'name' => $name,
            'contact_number' => '+60000000001',
            'whatsapp_number' => '+60000000001',
            'email' => $email,
            'role' => 'Felo Kolej Tun Razak',
            'faculty_department' => 'Faculty of Engineering',
        ]);
    }

    private function createRoster(
        PicDirectory $fellow,
        int $week,
        string $weekStart,
        string $weekEnd,
        bool $showContacts = true,
    ): FellowDutyRoster {
        return FellowDutyRoster::create([
            'fellow_id' => $fellow->id,
            'semester_label' => 'Semester 1, 2026/2027',
            'academic_week' => $week,
            'week_start_date' => $weekStart,
            'week_end_date' => $weekEnd,
            'assigned_zone' => 'Residential Wings',
            'assigned_blocks' => 'Blok TR-A, Blok TR-B',
            'duty_office_location' => 'Bilik Felo 01, Blok TR-B',
            'consultation_hours' => '6:00 PM – 11:00 PM daily',
            'emergency_hotline' => '+6075533012',
            'show_contact_details' => $showContacts,
        ]);
    }
}
