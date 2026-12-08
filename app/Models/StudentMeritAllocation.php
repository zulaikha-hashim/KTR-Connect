<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMeritAllocation extends Model
{
    protected $fillable = [
        'matric_number',
        'activity_application_id',
        'merit_type_id',
        'points_awarded',
        'attendance_id',
        'awarded_at',
    ];

    protected function casts(): array
    {
        return [
            'points_awarded' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }

    public function meritType(): BelongsTo
    {
        return $this->belongsTo(MeritType::class);
    }

    public function activityApplication(): BelongsTo
    {
        return $this->belongsTo(ActivityApplication::class);
    }
}
