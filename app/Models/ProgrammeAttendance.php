<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProgrammeAttendance extends Model
{
    protected $fillable = [
        'activity_application_id',
        'matric_number',
        'student_name',
        'role',
        'status',
        'verified_by',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
        ];
    }

    public function activityApplication(): BelongsTo
    {
        return $this->belongsTo(ActivityApplication::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function meritAllocation(): HasOne
    {
        return $this->hasOne(
            StudentMeritAllocation::class,
            'attendance_id'
        );
    }
}
