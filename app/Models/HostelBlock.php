<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelBlock extends Model
{
    protected $fillable = [
        'code',
        'name',
        'residential_zone',
    ];

    public function sessionEligibilities(): HasMany
    {
        return $this->hasMany(HostelBlockSessionEligibility::class);
    }

    public function designatedGenderForSession(?int $sessionId): string
    {
        return $this->sessionEligibilities
            ->firstWhere('hostel_academic_session_id', $sessionId)
            ?->designated_gender ?? $this->residential_zone;
    }

    public function closures(): HasMany
    {
        return $this->hasMany(HostelBlockClosure::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(
            HostelRoom::class,
            'hostel_block_id'
        );
    }
}