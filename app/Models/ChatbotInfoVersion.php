<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatbotInfoVersion extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'chatbot_info_id',
        'category',
        'target_audience',
        'title',
        'keywords',
        'content',
        'faqs',
        'admin_id',
        'status',
        'is_current',
    ];

    protected function casts(): array
    {
        return [
            'faqs' => 'array',
            'is_current' => 'boolean',
        ];
    }

    public function chatbotInfo(): BelongsTo
    {
        return $this->belongsTo(ChatbotInfo::class);
    }
}
