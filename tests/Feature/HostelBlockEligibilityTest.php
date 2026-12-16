<?php

namespace Tests\Feature;

use App\Models\HostelAcademicSession;
use App\Models\HostelBlock;
use App\Models\HostelReservation;
use App\Models\HostelStudentProfile;
use App\Models\User;
use App\Services\Hostel\MockStudentAllocationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HostelBlockEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Preview routes require the local environment, which enables CSRF.
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withoutVite();
    }

    public function test_semester_override_leaves_existing_placement_and_other_semester_eligibility_intact(): void
    {
        $admin = User::factory()->create([
        'role' => 'admin',
            ]);

        $this->actingAs($admin);

        $firstSemester = $this->createSemester(1);
        $secondSemester = $this->createSemester(2);
        $block = HostelBlock::create([
            'code' => 'K11',
            'name' => 'Block K11',
            'residential_zone' => 'male',
        ]);
        $room = $block->rooms()->create([
            'room_number' => 'K11-01-101',
            'floor_level' => 1,
            'category' => 'single_standard',
        ]);
        $bed = $room->beds()->create(['label' => 'A']);
        $firstResident = User::factory()->create();
        $placement = HostelReservation::create([
            'reference' => 'TEST-SEM-1',
            'user_id' => $firstResident->id,
            'hostel_bed_id' => $bed->id,
            'hostel_academic_session_id' => $firstSemester->id,
            'status' => 'confirmed',
            'hold_started_at' => now()->utc(),
            'hold_expires_at' => now()->utc(),
            'confirmed_at' => now()->utc(),
        ]);

        $url = "http://localhost/admin/hostel/blocks/{$block->id}/eligibility";
        $change = ['original_gender' => 'male', 'designated_gender' => 'female'];

        $this->patch($url, $change + ['session' => $firstSemester->id])
            ->assertSessionHasErrors('designated_gender');

        $this->patch($url, $change + ['session' => $secondSemester->id])
            ->assertSessionHasNoErrors()
            ->assertRedirectContains('session=' . $secondSemester->id);

        $this->assertDatabaseHas('hostel_block_session_eligibilities', [
            'hostel_block_id' => $block->id,
            'hostel_academic_session_id' => $secondSemester->id,
            'designated_gender' => 'female',
        ]);
        $this->assertSame('male', $block->fresh()->residential_zone);
        $this->assertSame('confirmed', $placement->refresh()->status);
        $this->assertSame($bed->id, $placement->hostel_bed_id);

        $this->get('http://localhost/admin/hostel/rooms?session=' . $firstSemester->id)
            ->assertInertia(fn (Assert $page) => $page
                ->where('rooms.0.block.residential_zone', 'male')
                ->where('rooms.0.beds.0.availability_status', 'occupied'));

        $this->get('http://localhost/admin/hostel/rooms?session=' . $secondSemester->id)
            ->assertInertia(fn (Assert $page) => $page
                ->where('rooms.0.block.residential_zone', 'female')
                ->where('rooms.0.beds.0.availability_status', 'available'));

        $this->get('http://localhost/admin/hostel/simulation/allocations?session=' . $secondSemester->id)
            ->assertInertia(fn (Assert $page) => $page
                ->where('beds.0.gender', 'female')
                ->where('beds.0.available', true));

        $profile = HostelStudentProfile::create([
            'user_id' => User::factory()->create()->id,
            'matric_number' => 'SIMTEST01',
            'faculty' => 'Computing',
            'gender' => 'female',
            'source' => 'mock_utmdigital',
            'synced_at' => now()->utc(),
        ]);
        $newPlacement = app(MockStudentAllocationService::class)->allocate(
            $profile->id,
            $secondSemester->id,
            $bed->id,
        );

        $this->assertSame('confirmed', $newPlacement->status);
        $this->assertSame($secondSemester->id, $newPlacement->hostel_academic_session_id);
    }

    private function createSemester(int $number): HostelAcademicSession
    {
        return HostelAcademicSession::create([
            'name' => "Sem {$number}, 2026/2027",
            'academic_year' => '2026/2027',
            'semester' => $number,
        ]);
    }
}
