<?php
namespace Database\Seeders;

use App\Models\MeritType;
use Illuminate\Database\Seeder;

class AttendanceMeritTypeSeeder extends Seeder
{
    public function run(): void
    {
        // Never overwrite an administrator's existing configuration.
        MeritType::firstOrCreate(['code'=>'MERAH'], ['name'=>'Merit Merah','points'=>1,'badge_color'=>'red']);
        MeritType::firstOrCreate(['code'=>'BIRU'], ['name'=>'Merit Biru','points'=>2,'badge_color'=>'blue']);
    }
}
