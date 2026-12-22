<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'student_id',
        'name',
        'email',
        'programme',
    ];

    public function residentialRecords(): HasMany
    {
        return $this->hasMany(ResidentialRecord::class, 'student_id', 'student_id');
    }
}
