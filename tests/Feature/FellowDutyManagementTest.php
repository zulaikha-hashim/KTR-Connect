<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FellowDutyManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'fellow_duty_test',
            'database.connections.fellow_duty_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('fellow_duty_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('student');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });
        Schema::create('pic_directory', function (Blueprint $table) {
            $table->id();
            $table->string('photo_path');
            $table->string('name');
            $table->string('contact_number', 30);
            $table->string('email')->unique();
            $table->string('role', 100);
            $table->timestamps();
        });
        Schema::create('pic_directory_academic_session', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pic_directory_id')->constrained('pic_directory')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['pic_directory_id', 'academic_session_id']);
        });
        Schema::create('activity_applications', function (Blueprint $table) {
            $table->id();
            $table->string('activity_name')->nullable();
            $table->string('organization')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->string('venue')->nullable();
            $table->string('merit_tier')->nullable();
            $table->string('google_sheet_url')->nullable();
            $table->softDeletes();
        });
        Schema::create('fellow_duty_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fellow_id')->nullable()->constrained('pic_directory')->nullOnDelete();
            $table->string('semester_label', 100);
            $table->unsignedTinyInteger('academic_week');
            $table->date('week_start_date');
            $table->date('week_end_date');
            $table->string('assigned_zone', 150);
            $table->string('assigned_blocks', 255);
            $table->string('duty_office_location', 255);
            $table->string('consultation_hours', 150);
            $table->string('emergency_hotline', 30)->nullable();
            $table->boolean('show_contact_details')->default(false);
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->string('duty_period', 100)->nullable();
            $table->foreignId('replacement_fellow_id')->nullable()->constrained('pic_directory')->nullOnDelete();
            $table->string('primary_status', 20)->default('Available');
            $table->string('replacement_status', 20)->default('Available');
            $table->timestamps();
            $table->unique(['academic_session_id', 'academic_week'], 'fellow_roster_session_week_unique');
        });
        Schema::create('fellow_duty_roster_standbys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fellow_duty_roster_id')->constrained('fellow_duty_rosters')->cascadeOnDelete();
            $table->foreignId('pic_directory_id')->nullable()->constrained('pic_directory')->nullOnDelete();
            $table->string('status', 20)->default('On Standby');
            $table->timestamps();
            $table->unique(['fellow_duty_roster_id', 'pic_directory_id'], 'fellow_roster_standby_unique');
        });
    }

    public function test_admin_assignment_flows_through_student_dashboard_and_roster(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $session = AcademicSession::create([
            'name' => '2026/2027 Semester 1',
            'is_current' => true,
        ]);
        $primary = $this->createPerson('Primary Fellow', 'Felo', $session);
        $replacement = $this->createPerson('Replacement Fellow', 'Fellow', $session);
        $standby = $this->createPerson('Head Fellow', 'Head Fellow', $session);
        $start = today()->toDateString();
        $end = today()->addDays(6)->toDateString();

        $assignment = [
            'academic_session_id' => $session->id,
            'academic_week' => 1,
            'duty_period' => 'Week 1',
            'week_start_date' => $start,
            'week_end_date' => $end,
            'fellow_id' => $primary->id,
            'replacement_fellow_id' => $replacement->id,
            'primary_status' => 'Unavailable',
            'replacement_status' => 'Available',
            'standby_assignments' => [[
                'pic_directory_id' => $standby->id,
                'status' => 'On Standby',
            ]],
            'assigned_zone' => 'South',
            'assigned_blocks' => 'A, B',
            'duty_office_location' => 'KTR Administration Office',
            'consultation_hours' => '9:00–17:00',
            'emergency_hotline' => null,
            'show_contact_details' => true,
        ];

        $this->actingAs($admin)
            ->post(route('admin.fellow-duty.store'), $assignment)
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $this->actingAs($admin)
            ->post(route('admin.fellow-duty.store'), $assignment)
            ->assertSessionHasErrors('week_start_date');

        $samePersonAssignment = $assignment;
        $samePersonAssignment['replacement_fellow_id'] = $primary->id;
        $this->actingAs($admin)
            ->post(route('admin.fellow-duty.store'), $samePersonAssignment)
            ->assertSessionHasErrors('replacement_fellow_id');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.active_role', 'Replacement Fellow')
                ->where('currentDuty.active_fellow.name', 'Replacement Fellow')
                ->where('currentDuty.primary_fellow.name', 'Primary Fellow')
                ->where('currentDuty.assigned_blocks', 'A, B'));

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/DutyRoster')
                ->has('semesterRoster', 1)
                ->where('semesterRoster.0.is_current', true)
                ->where('semesterRoster.0.replacement_fellow', 'Replacement Fellow'));

        $rosterId = FellowDutyRoster::query()->value('id');
        $assignment['primary_status'] = 'Available';
        $assignment['replacement_status'] = 'Unavailable';

        $this->actingAs($admin)
            ->put(route('admin.fellow-duty.update', $rosterId), $assignment)
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.active_role', 'Primary Fellow')
                ->where('currentDuty.active_fellow.name', 'Primary Fellow'));

        $assignment['primary_status'] = 'Unavailable';
        $assignment['replacement_status'] = 'Unavailable';
        $this->actingAs($admin)
            ->put(route('admin.fellow-duty.update', $rosterId), $assignment)
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.active_role', 'Standby Personnel')
                ->where('currentDuty.active_fellow.name', 'Head Fellow'));

        $assignment['standby_assignments'][0]['status'] = 'Unavailable';
        $this->actingAs($admin)
            ->put(route('admin.fellow-duty.update', $rosterId), $assignment)
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.active_fellow', null)
                ->where('currentDuty.office_contact.name', 'KTR College Office'));

        $assignment['standby_assignments'][0]['status'] = 'On Standby';
        $this->actingAs($admin)
            ->put(route('admin.fellow-duty.update', $rosterId), $assignment)
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $primary->delete();
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentDuty.primary_fellow.name', 'Personnel no longer available')
                ->where('currentDuty.active_fellow.name', 'Head Fellow'));

        $this->actingAs($admin)
            ->delete(route('admin.fellow-duty.destroy', $rosterId))
            ->assertRedirect(route('admin.fellow-duty.index', ['session' => $session->id]));

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentAssignment', null)
                ->has('semesterRoster', 0));
    }

    public function test_student_and_admin_roles_cannot_access_each_others_duty_pages(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)
            ->get(route('admin.fellow-duty.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('student.duty-roster'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('academicSession', null)
                ->where('statusMessage', 'No current academic session has been configured.'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('student.duty-roster'))
            ->assertForbidden();
    }

    public function test_admin_roster_summary_and_gaps_follow_saved_academic_weeks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $session = AcademicSession::create([
            'name' => '2026/2027 Semester 2',
            'is_current' => true,
        ]);
        $primary = $this->createPerson('Roster Primary', 'Felo', $session);
        $replacement = $this->createPerson('Roster Replacement', 'Fellow', $session);

        FellowDutyRoster::create([
            'academic_session_id' => $session->id,
            'semester_label' => $session->name,
            'academic_week' => 1,
            'duty_period' => 'Week 1',
            'week_start_date' => today()->subDays(14)->toDateString(),
            'week_end_date' => today()->subDays(8)->toDateString(),
            'fellow_id' => $primary->id,
            'primary_status' => 'Available',
            'replacement_status' => 'Unavailable',
            'assigned_blocks' => 'A, B',
            'assigned_zone' => 'North',
            'duty_office_location' => 'KTR Office',
            'consultation_hours' => '9:00–17:00',
            'show_contact_details' => true,
        ]);
        FellowDutyRoster::create([
            'academic_session_id' => $session->id,
            'semester_label' => $session->name,
            'academic_week' => 3,
            'duty_period' => 'Week 3',
            'week_start_date' => today()->toDateString(),
            'week_end_date' => today()->addDays(6)->toDateString(),
            'fellow_id' => $primary->id,
            'replacement_fellow_id' => $replacement->id,
            'primary_status' => 'Unavailable',
            'replacement_status' => 'Available',
            'assigned_blocks' => 'C',
            'assigned_zone' => 'South',
            'duty_office_location' => 'KTR Office',
            'consultation_hours' => '9:00–17:00',
            'show_contact_details' => true,
        ]);
        FellowDutyRoster::create([
            'academic_session_id' => $session->id,
            'semester_label' => $session->name,
            'academic_week' => 5,
            'duty_period' => 'Week 5',
            'week_start_date' => today()->addDays(14)->toDateString(),
            'week_end_date' => today()->addDays(20)->toDateString(),
            'fellow_id' => $primary->id,
            'primary_status' => 'Available',
            'replacement_status' => 'Unavailable',
            'assigned_blocks' => 'D',
            'assigned_zone' => 'West',
            'duty_office_location' => 'KTR Office',
            'consultation_hours' => '9:00–17:00',
            'show_contact_details' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.fellow-duty.index', ['session' => $session->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistics.total_fellows_assigned', 2)
                ->where('statistics.currently_available_fellows', 1)
                ->where('statistics.assigned_academic_weeks', 3)
                ->where('statistics.unassigned_academic_weeks', 2)
                ->where('statistics.latest_academic_week', 5)
                ->where('currentAssignment.active_role', 'Replacement Fellow')
                ->has('rosterWeeks', 5)
                ->where('rosterWeeks.0.status', 'Completed')
                ->where('rosterWeeks.1.status', 'Unassigned')
                ->where('rosterWeeks.2.status', 'Current')
                ->where('rosterWeeks.3.status', 'Unassigned')
                ->where('rosterWeeks.4.status', 'Upcoming'));
    }

    public function test_admin_empty_roster_does_not_invent_available_or_unassigned_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $session = AcademicSession::create([
            'name' => '2026/2027 Semester 3',
            'is_current' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.fellow-duty.index', ['session' => $session->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistics.total_fellows_assigned', 0)
                ->where('statistics.currently_available_fellows', null)
                ->where('statistics.assigned_academic_weeks', 0)
                ->where('statistics.unassigned_academic_weeks', null)
                ->where('currentAssignment', null)
                ->has('rosterWeeks', 0));
    }

    public function test_admin_dashboard_receives_empty_props_when_no_session_exists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.fellow-duty.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FellowDutyManagement')
                ->has('sessions', 0)
                ->where('selectedSessionId', null)
                ->where('statistics', null)
                ->where('currentAssignment', null)
                ->has('assignments', 0)
                ->has('rosterWeeks', 0));
    }

    public function test_current_week_gap_is_highlighted_when_saved_dates_define_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $session = AcademicSession::create([
            'name' => '2026/2027 Semester 4',
            'is_current' => true,
        ]);
        $fellow = $this->createPerson('Gap Week Fellow', 'Felo', $session);
        $base = [
            'academic_session_id' => $session->id,
            'semester_label' => $session->name,
            'fellow_id' => $fellow->id,
            'primary_status' => 'Available',
            'replacement_status' => 'Unavailable',
            'assigned_blocks' => 'A',
            'assigned_zone' => 'North',
            'duty_office_location' => 'KTR Office',
            'consultation_hours' => '9:00–17:00',
            'show_contact_details' => true,
        ];

        FellowDutyRoster::create([
            ...$base,
            'academic_week' => 1,
            'duty_period' => 'Week 1',
            'week_start_date' => today()->subDays(7)->toDateString(),
            'week_end_date' => today()->subDay()->toDateString(),
        ]);
        FellowDutyRoster::create([
            ...$base,
            'academic_week' => 3,
            'duty_period' => 'Week 3',
            'week_start_date' => today()->addDays(7)->toDateString(),
            'week_end_date' => today()->addDays(13)->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.fellow-duty.index', ['session' => $session->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentAssignment', null)
                ->where('currentAcademicWeek', 2)
                ->where('rosterWeeks.1.status', 'Unassigned')
                ->where('rosterWeeks.1.is_current', true));
    }

    private function createPerson(string $name, string $role, AcademicSession $session): PicDirectory
    {
        $person = PicDirectory::create([
            'name' => $name,
            'role' => $role,
            'email' => str_replace(' ', '.', strtolower($name)).'@example.test',
            'contact_number' => '0123456789',
            'photo_path' => '',
        ]);
        $person->academicSessions()->attach($session);

        return $person;
    }
}
