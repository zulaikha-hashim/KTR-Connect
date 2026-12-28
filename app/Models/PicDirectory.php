<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PicDirectory extends Model
{
    protected $table = 'pic_directory';

    protected $fillable = [
        'photo_path',
        'name',
        'contact_number',
        'whatsapp_number',
        'email',
        'role',
        'faculty_department',
        'parent_id',
        'level',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function academicSessions(): BelongsToMany
    {
        return $this->belongsToMany(
            AcademicSession::class,
            'pic_directory_academic_session',
            'pic_directory_id',
            'academic_session_id'
        )->withTimestamps();
    }

}
