<?php

namespace Tests\Feature;

use App\Models\HostelAcademicSession;
use App\Models\HostelBlock;
use App\Models\HostelBlockClosure;
use App\Models\HostelReservation;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HostelBlockClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_block_closure_protects_its_semester_and_preserves_existing_placement(): void
    {
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withoutVite();
        $this->freezeTime();

        $admin = User::factory()->create([
            'email' => 'hostel-demo-admin@example.invalid',
            'role' => 'admin',
        ]);

        $this->actingAs($admin);
        
        $first = $this->createSession(1);
        $second = $this->createSession(2);
        $block = HostelBlock::create([
            'code' => 'K08', 'name' => 'Block K08', 'residential_zone' => 'female',
        ]);
        $room = $block->rooms()->create([
            'room_number' => 'K08-01-101', 'floor_level' => 1, 'category' => 'double_sharing',
        ]);
        $occupiedBed = $room->beds()->create(['label' => 'A']);
        $room->beds()->create(['label' => 'B']);
        $resident = User::factory()->create();
        $placement = HostelReservation::create([
            'reference' => 'TEST-CLOSURE',
            'user_id' => $resident->id,
            'hostel_bed_id' => $occupiedBed->id,
            'hostel_academic_session_id' => $second->id,
            'status' => 'confirmed',
            'hold_started_at' => now()->utc(),
            'hold_expires_at' => now()->utc(),
            'confirmed_at' => now()->utc(),
        ]);

        $url = "http://localhost/admin/hostel/blocks/{$block->id}/closures";
        $start = now('Asia/Kuala_Lumpur')->addDay()->startOfMinute();
        $this->post($url, [
            'session' => $second->id,
            'reason' => 'Renovation',
            'starts_at' => $start->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors()->assertRedirectContains('session=' . $second->id);

        $closure = HostelBlockClosure::sole();
        $this->assertTrue($closure->starts_at->equalTo($start));
        $this->assertSame('confirmed', $placement->refresh()->status);

        $this->get("http://localhost/admin/hostel/rooms?session={$second->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('rooms.0.block_closure.active', false)
                ->where('rooms.0.beds.0.reservation.student_name', $resident->name)
                ->where('rooms.0.beds.1.availability_status', 'available'));
        $this->get("http://localhost/admin/hostel/simulation/allocations?session={$second->id}")
            ->assertInertia(fn (Assert $page) => $page->where('beds.1.available', false));
        $this->get("http://localhost/admin/hostel/simulation/allocations?session={$first->id}")
            ->assertInertia(fn (Assert $page) => $page->where('beds.1.available', true));

        $this->travel(2)->days();

        $this->get("http://localhost/admin/hostel/rooms?session={$second->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('rooms.0.block_closure.active', true)
                ->where('rooms.0.beds.0.availability_status', 'occupied')
                ->where('rooms.0.beds.1.availability_status', 'unavailable'));

        $this->patch("{$url}/{$closure->id}/reopen", [
            'session' => $second->id,
            'reason' => 'Repairs completed',
        ])->assertSessionHasNoErrors()->assertRedirectContains('session=' . $second->id);

        $this->assertNotNull($closure->refresh()->ended_at);
        $this->assertSame('Repairs completed', $closure->end_reason);
        $this->get("http://localhost/admin/hostel/simulation/allocations?session={$second->id}")
            ->assertInertia(fn (Assert $page) => $page->where('beds.1.available', true));
    }

    private function createSession(int $semester): HostelAcademicSession
    {
        return HostelAcademicSession::create([
            'name' => "Sem {$semester}, 2026/2027",
            'academic_year' => '2026/2027',
            'semester' => $semester,
        ]);
    }
}
