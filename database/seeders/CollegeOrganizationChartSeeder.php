<?php

namespace Database\Seeders;

use App\Models\PicDirectory;
use Illuminate\Database\Seeder;

class CollegeOrganizationChartSeeder extends Seeder
{
    public function run(): void
    {
        $chair = PicDirectory::updateOrCreate(
            ['email' => 'ketua.felo@example.test'],
            [
                'photo_path' => '',
                'name' => 'Contoh Ketua Felo',
                'contact_number' => '',
                'role' => 'Ketua Felo',
                'level' => 1,
                'parent_id' => null,
            ],
        );

        $deputies = [
            [
                'email' => 'timbalan.pentadbiran@example.test',
                'name' => 'Contoh Timbalan Ketua Felo (Pentadbiran)',
                'role' => 'Timbalan Ketua Felo (Pentadbiran)',
            ],
            [
                'email' => 'timbalan.aktiviti@example.test',
                'name' => 'Contoh Timbalan Ketua Felo (Aktiviti)',
                'role' => 'Timbalan Ketua Felo (Aktiviti)',
            ],
        ];

        foreach ($deputies as $index => $attributes) {
            $deputy = PicDirectory::updateOrCreate(
                ['email' => $attributes['email']],
                [
                    ...$attributes,
                    'photo_path' => '',
                    'contact_number' => '',
                    'level' => 2,
                    'parent_id' => $chair->id,
                ],
            );

            $committeeMembers = $index === 0
                ? [
                    ['email' => 'setiausaha@example.test', 'name' => 'Contoh Setiausaha', 'role' => 'Setiausaha'],
                    ['email' => 'bendahari@example.test', 'name' => 'Contoh Bendahari', 'role' => 'Bendahari'],
                ]
                : [
                    ['email' => 'biro.aktiviti@example.test', 'name' => 'Contoh Ahli Jawatankuasa Aktiviti', 'role' => 'Biro Aktiviti'],
                    ['email' => 'biro.kebajikan@example.test', 'name' => 'Contoh Ahli Jawatankuasa Kebajikan', 'role' => 'Biro Kebajikan'],
                ];

            foreach ($committeeMembers as $member) {
                PicDirectory::updateOrCreate(
                    ['email' => $member['email']],
                    [
                        ...$member,
                        'photo_path' => '',
                        'contact_number' => '',
                        'level' => 3,
                        'parent_id' => $deputy->id,
                    ],
                );
            }
        }
    }
}
