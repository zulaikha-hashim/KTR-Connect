<?php

namespace Tests\Feature;

use App\Models\ActivityApplication;
use App\Models\ActivityParticipation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentMeritTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_only_sees_merit_records_linked_to_their_sign_in_email(): void
    {
        $student = User::factory()->create([
            'email' => 'student@example.test',
            'role' => 'student',
        ]);
        $activity = ActivityApplication::create([
            'activity_name' => 'Merit Activity',
            'status' => 'approved',
        ]);
        $otherActivity = ActivityApplication::create([
            'activity_name' => 'Another Student Activity',
            'status' => 'approved',
        ]);

        ActivityParticipation::create([
            'activity_application_id' => $activity->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0001',
            'student_name' => 'Sample Student',
            'student_email' => 'STUDENT@example.test',
            'role' => 'Participant',
            'merit_allocation' => 15,
        ]);
        ActivityParticipation::create([
            'activity_application_id' => $otherActivity->id,
            'academic_year' => '2026/2027',
            'semester' => 1,
            'student_id' => 'A23CS0002',
            'student_name' => 'Another Student',
            'student_email' => 'another@example.test',
            'role' => 'Participant',
            'merit_allocation' => 20,
        ]);

        $this->actingAs($student)
            ->get(route('student.merit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Merit')
                ->where('totalMerit', 15)
                ->where('activityCount', 1)
                ->has('participations', 1)
                ->where('participations.0.activity_application.activity_name', 'Merit Activity'));
    }
}
