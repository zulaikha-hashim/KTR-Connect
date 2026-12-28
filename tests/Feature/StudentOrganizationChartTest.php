<?php

namespace Tests\Feature;

use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentOrganizationChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_shows_database_hierarchy_in_level_order(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $chair = $this->createMember('chair@example.test', 'Ketua Felo', 1);
        $deputy = $this->createMember('deputy@example.test', 'Timbalan Ketua Felo', 2, $chair->id);
        $this->createMember('committee@example.test', 'Setiausaha', 3, $deputy->id);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard')
                ->has('orgMembers', 3)
                ->where('orgMembers.0.position', 'Ketua Felo')
                ->where('orgMembers.0.level', 1)
                ->where('orgMembers.1.parent_id', $chair->id)
                ->where('orgMembers.2.position', 'Setiausaha')
                ->where('orgMembers.2.level', 3));
    }

    public function test_student_dashboard_uses_recorded_merit_participation_and_duty_availability(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $principal = $this->createMember('principal@example.test', 'College Principal', 1);
        $headFellow = $this->createMember('head-fellow@example.test', 'Ketua Felo', 2, $principal->id);
        $replacement = $this->createMember('replacement@example.test', 'Felo Kolej Tun Razak', 3, $headFellow->id);

        $participatedActivity = ActivityApplication::create([
            'activity_name' => 'Participated Activity',
            'status' => 'approved',
            'start_at' => now()->addDay(),
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $participatedActivity->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0001',
            'student_name' => $student->name,
            'student_email' => $student->email,
            'merit_allocation' => 12,
        ]);
        ActivityApplication::create([
            'activity_name' => 'Upcoming Activity',
            'status' => 'approved',
            'start_at' => now()->addDays(2),
        ]);
        FellowDutyRoster::create([
            'fellow_id' => $headFellow->id,
            'replacement_fellow_id' => $replacement->id,
            'semester_label' => 'Semester 1, 2026/2027',
            'academic_week' => 1,
            'week_start_date' => today()->toDateString(),
            'week_end_date' => today()->addDays(6)->toDateString(),
            'assigned_zone' => 'Residential Wings',
            'assigned_blocks' => 'TR01, TR02',
            'duty_office_location' => 'Felo Office',
            'consultation_hours' => '6:00 PM – 11:00 PM',
            'primary_status' => 'Available',
            'replacement_status' => 'Unavailable',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard')
                ->where('activitiesJoined', 1)
                ->where('totalMeritPoints', 12)
                ->where('upcomingActivitiesCount', 2)
                ->where('availableFellows', 1)
                ->has('participationActivities', 1)
                ->where('participationActivities.0.activity_name', 'Participated Activity')
                ->where('participationActivities.0.merit_allocation', 12)
                ->has('meritBreakdown', 1)
                ->where('meritBreakdown.0.points', 12)
                ->has('monthlyParticipation', 6)
                ->where('monthlyParticipation.5.count', 1)
                ->where('staffAvailability.0.name', 'College Principal')
                ->where('staffAvailability.0.availability', null)
                ->where('staffAvailability.1.availability', 'Available'));
    }

    public function test_students_can_open_the_read_only_organization_chart_page(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('student.organization-chart'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/OrganizationChart')
                ->has('orgMembers'));
    }

    private function createMember(string $email, string $position, int $level, ?int $parentId = null): PicDirectory
    {
        return PicDirectory::create([
            'photo_path' => '',
            'name' => $position,
            'contact_number' => '',
            'email' => $email,
            'role' => $position,
            'level' => $level,
            'parent_id' => $parentId,
        ]);
    }
}
