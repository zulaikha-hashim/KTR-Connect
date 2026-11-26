<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatbotInfo extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'category',
        'target_audience',
        'title',
        'keywords',
        'content',
        'faqs',
        'admin_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'faqs' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ChatbotInfoVersion::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ChatbotInfoLog::class);
    }
}