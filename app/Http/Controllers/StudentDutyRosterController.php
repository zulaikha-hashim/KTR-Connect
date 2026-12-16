<?php

namespace App\Http\Controllers;

use App\Support\StudentDutyRosterData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentDutyRosterController extends Controller
{
    public function index(Request $request, StudentDutyRosterData $rosterData)
    {
        return Inertia::render('Student/DutyRoster', [
            ...$rosterData->forDate(Carbon::today()),
            'studentName' => $request->user()->name,
        ]);
    }
}
