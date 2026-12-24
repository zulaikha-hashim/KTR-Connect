<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HostelBlockSessionEligibility extends Model
{
    protected $fillable = [
        'hostel_academic_session_id',
        'designated_gender',
    ];
}
