<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HostelBlockClosure extends Model
{
    protected $fillable = [
        'hostel_block_id',
        'hostel_academic_session_id',
        'starts_at',
        'reason',
        'created_by',
        'ended_at',
        'ended_by',
        'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }
}
