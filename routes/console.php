<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::call(
    fn () => \App\Http\Controllers\StaffAttendanceController::finalize()
)
    ->name('staff-attendance-finalization')
    ->everyMinute()
    ->withoutOverlapping();