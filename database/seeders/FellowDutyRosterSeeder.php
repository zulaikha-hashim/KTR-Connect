<?php

namespace Database\Seeders;

use App\Models\FellowDutyRoster;
use App\Models\PicDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class FellowDutyRosterSeeder extends Seeder
{
    public function run(): void
    {
        $fellows = [
            PicDirectory::updateOrCreate(
                ['email' => 'duty.fellow.one@example.test'],
                [
                    'photo_path' => '',
                    'name' => 'Contoh Felo Bertugas 1',
                    'contact_number' => '+60000000001',
                    'whatsapp_number' => '+60000000001',
                    'role' => 'Felo Kolej Tun Razak',
                    'faculty_department' => 'School of Computing, Faculty of Engineering',
                ],
            ),
            PicDirectory::updateOrCreate(
                ['email' => 'duty.fellow.two@example.test'],
                [
                    'photo_path' => '',
                    'name' => 'Contoh Felo Bertugas 2',
                    'contact_number' => '+60000000002',
                    'whatsapp_number' => '+60000000002',
                    'role' => 'Felo Kolej Tun Razak',
                    'faculty_department' => 'Faculty of Electrical Engineering',
                ],
            ),
            PicDirectory::updateOrCreate(
                ['email' => 'duty.fellow.three@example.test'],
                [
                    'photo_path' => '',
                    'name' => 'Contoh Felo Bertugas 3',
                    'contact_number' => '+60000000003',
                    'whatsapp_number' => '+60000000003',
                    'role' => 'Felo Kolej Tun Razak',
                    'faculty_department' => 'Faculty of Science',
                ],
            ),
        ];

        $semesterStart = CarbonImmutable::parse('2026-09-09');
        $semesterLabel = 'Semester 1, 2026/2027';
        $blocks = [
            'Blok TR-A, TR-B',
            'Blok TR-C, TR-D',
            'Blok TR-E, TR-F',
            'Blok TR-G, TR-H',
        ];

        for ($week = 1; $week <= 14; $week++) {
            $weekStart = $semesterStart->addWeeks($week - 1);
            $fellow = $fellows[($week - 1) % count($fellows)];

            FellowDutyRoster::updateOrCreate(
                [
                    'semester_label' => $semesterLabel,
                    'academic_week' => $week,
                ],
                [
                    'fellow_id' => $fellow->id,
                    'week_start_date' => $weekStart->toDateString(),
                    'week_end_date' => $weekStart->addDays(6)->toDateString(),
                    'assigned_zone' => 'Residential Wings',
                    'assigned_blocks' => $blocks[($week - 1) % count($blocks)],
                    'duty_office_location' => 'Bilik Felo 01, Aras Bawah, Blok TR-B',
                    'consultation_hours' => '6:00 PM – 11:00 PM daily',
                    'emergency_hotline' => '+6075533012',
                    'show_contact_details' => true,
                ],
            );
        }
    }
}
