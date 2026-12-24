<?php

namespace App\Http\Controllers;

use App\Support\StudentDutyRosterData;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentDutyRosterController extends Controller
{
    public function index(Request $request, StudentDutyRosterData $rosterData)
    {
        return Inertia::render('Student/DutyRoster', [
            ...$rosterData->forDate(CarbonImmutable::now(config('app.timezone'))->startOfDay()),
            'studentName' => $request->user()->name,
        ]);
    }
}
