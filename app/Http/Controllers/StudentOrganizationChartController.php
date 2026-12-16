<?php

namespace App\Http\Controllers;

use App\Models\ActivityApplication;
use App\Models\PicDirectory;
use App\Support\StudentDutyRosterData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class StudentOrganizationChartController extends Controller
{
    public function dashboard(Request $request, StudentDutyRosterData $rosterData)
    {
        return Inertia::render('Student/Dashboard', [
            'activities' => ActivityApplication::query()
                ->where('status', 'approved')
                ->where('start_at', '>=', now())
                ->orderBy('start_at')
                ->get([
                    'id',
                    'activity_name',
                    'organization',
                    'start_at',
                    'venue',
                    'merit_tier',
                    'google_sheet_url',
                ]),
            'orgMembers' => $this->organizationMembers(),
            'currentDuty' => $rosterData->currentAssignment(Carbon::today()),
            'studentName' => $request->user()->name,
        ]);
    }

    public function index(Request $request)
    {
        return Inertia::render('Student/OrganizationChart', [
            'orgMembers' => $this->organizationMembers(),
            'studentName' => $request->user()->name,
        ]);
    }

    private function organizationMembers()
    {
        return PicDirectory::query()
            ->whereNotNull('level')
            ->orderBy('level')
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'email', 'photo_path', 'level', 'parent_id'])
            ->map(fn (PicDirectory $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'position' => $member->role,
                'email' => $member->email,
                'level' => $member->level,
                'parent_id' => $member->parent_id,
                'photo_url' => $member->photo_path
                    ? Storage::disk('public')->url($member->photo_path)
                    : null,
            ])
            ->values();
    }
}
