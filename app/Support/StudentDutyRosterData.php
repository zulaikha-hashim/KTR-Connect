<?php

namespace App\Support;

use App\Models\FellowDutyRoster;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class StudentDutyRosterData
{
    public function currentAssignment(Carbon $today): ?array
    {
        $roster = $this->currentRoster($today);

        return $roster ? $this->formatAssignment($roster, $today) : null;
    }

    public function forDate(Carbon $today): array
    {
        $currentRoster = $this->currentRoster($today);

        $semesterLabel = $currentRoster?->semester_label
            ?? FellowDutyRoster::query()
                ->whereDate('week_start_date', '<=', $today)
                ->orderByDesc('week_start_date')
                ->value('semester_label')
            ?? FellowDutyRoster::query()
                ->orderByDesc('week_start_date')
                ->value('semester_label');

        $rosterRows = $semesterLabel
            ? FellowDutyRoster::query()
                ->with('fellow')
                ->where('semester_label', $semesterLabel)
                ->orderBy('academic_week')
                ->get()
            : collect();

        return [
            'currentAssignment' => $currentRoster
                ? $this->formatAssignment($currentRoster, $today)
                : null,
            'semesterLabel' => $semesterLabel,
            'semesterRoster' => $rosterRows
                ->map(fn (FellowDutyRoster $roster) => $this->formatScheduleRow($roster, $today))
                ->values()
                ->all(),
        ];
    }

    private function currentRoster(Carbon $today): ?FellowDutyRoster
    {
        return FellowDutyRoster::query()
            ->with('fellow')
            ->whereDate('week_start_date', '<=', $today)
            ->whereDate('week_end_date', '>=', $today)
            ->orderByDesc('week_start_date')
            ->first();
    }

    private function formatAssignment(FellowDutyRoster $roster, Carbon $today): array
    {
        $fellow = $roster->fellow;
        $fellowData = [
            'name' => $fellow->name,
            'position' => $fellow->role,
            'faculty_department' => $fellow->faculty_department,
            'photo_url' => $fellow->photo_path
                ? Storage::disk('public')->url($fellow->photo_path)
                : null,
        ];

        if ($roster->show_contact_details) {
            foreach ([
                'email' => $fellow->email,
                'phone' => $fellow->contact_number,
                'whatsapp' => $fellow->whatsapp_number,
            ] as $field => $value) {
                if (filled($value)) {
                    $fellowData[$field] = $value;
                }
            }
        }

        $assignment = [
            'semester_label' => $roster->semester_label,
            'academic_week' => $roster->academic_week,
            'week_start_date' => $roster->week_start_date->toDateString(),
            'week_end_date' => $roster->week_end_date->toDateString(),
            'assigned_zone' => $roster->assigned_zone,
            'assigned_blocks' => $roster->assigned_blocks,
            'duty_office_location' => $roster->duty_office_location,
            'consultation_hours' => $roster->consultation_hours,
            'contact_authorized' => $roster->show_contact_details,
            'fellow' => $fellowData,
        ];

        if ($roster->show_contact_details && filled($roster->emergency_hotline)) {
            $assignment['emergency_hotline'] = $roster->emergency_hotline;
        }

        return $assignment;
    }

    private function formatScheduleRow(FellowDutyRoster $roster, Carbon $today): array
    {
        $isCurrent = $today->betweenIncluded($roster->week_start_date, $roster->week_end_date);

        return [
            'academic_week' => $roster->academic_week,
            'week_start_date' => $roster->week_start_date->toDateString(),
            'week_end_date' => $roster->week_end_date->toDateString(),
            'assigned_fellow' => $roster->fellow->name,
            'covered_blocks' => $roster->assigned_blocks,
            'contact_channel' => $this->contactChannel($roster),
            'is_current' => $isCurrent,
            'status' => $isCurrent
                ? 'On Active Duty Today'
                : ($today->lt($roster->week_start_date) ? 'Upcoming' : 'Completed'),
        ];
    }

    private function contactChannel(FellowDutyRoster $roster): string
    {
        if (! $roster->show_contact_details) {
            return 'Contact KTR Pejabat Am';
        }

        $channels = [];

        if (filled($roster->fellow->email)) {
            $channels[] = 'Email';
        }
        if (filled($roster->fellow->contact_number)) {
            $channels[] = 'Phone';
        }
        if (filled($roster->fellow->whatsapp_number)) {
            $channels[] = 'WhatsApp';
        }

        return $channels ? implode(' · ', $channels) : 'Not available';
    }
}
