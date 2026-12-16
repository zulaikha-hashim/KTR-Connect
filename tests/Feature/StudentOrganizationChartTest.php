<?php

namespace Tests\Feature;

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
