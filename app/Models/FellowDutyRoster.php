<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FellowDutyRoster extends Model
{
    protected $fillable = [
        'fellow_id',
        'semester_label',
        'academic_week',
        'week_start_date',
        'week_end_date',
        'assigned_zone',
        'assigned_blocks',
        'duty_office_location',
        'consultation_hours',
        'emergency_hotline',
        'show_contact_details',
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
        return $this->belongsTo(PicDirectory::class, 'fellow_id');
    }
}
