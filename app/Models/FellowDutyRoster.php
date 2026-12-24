<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FellowDutyRoster extends Model
{
    protected $fillable = [
        'fellow_id',
        'replacement_fellow_id',
        'academic_session_id',
        'semester_label',
        'academic_week',
        'duty_period',
        'week_start_date',
        'week_end_date',
        'assigned_zone',
        'assigned_blocks',
        'duty_office_location',
        'consultation_hours',
        'emergency_hotline',
        'show_contact_details',
        'primary_status',
        'replacement_status',
    ];

    protected function casts(): array
    {
        return [
            'academic_week' => 'integer',
            'week_start_date' => 'date:Y-m-d',
            'week_end_date' => 'date:Y-m-d',
            'show_contact_details' => 'boolean',
        ];
    }

    public function fellow(): BelongsTo
    {
        return $this->belongsTo(PicDirectory::class, 'fellow_id')
            ->withDefault(['name' => 'Personnel no longer available']);
    }

    public function replacementFellow(): BelongsTo
    {
        return $this->belongsTo(PicDirectory::class, 'replacement_fellow_id')
            ->withDefault(['name' => 'Not assigned']);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id')
            ->withDefault(['name' => $this->semester_label]);
    }

    public function standbyFellows(): BelongsToMany
    {
        return $this->belongsToMany(
            PicDirectory::class,
            'fellow_duty_roster_standbys',
            'fellow_duty_roster_id',
            'pic_directory_id',
        )->withPivot('status')->withTimestamps();
    }
}
