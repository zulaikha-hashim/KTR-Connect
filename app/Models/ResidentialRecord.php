<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentialRecord extends Model
{
    protected $fillable = [
        'student_id',
        'academic_session',
        'semester',
        'residential_status',
        'placement_start_date',
        'placement_end_date',
        'source_reference',
        'confirmed_at',
        'semester_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'placement_start_date' => 'date:Y-m-d',
            'placement_end_date' => 'date:Y-m-d',
            'confirmed_at' => 'datetime',
            'semester_completed_at' => 'date:Y-m-d',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }
}
