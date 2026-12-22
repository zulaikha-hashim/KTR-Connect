<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountStatusHistory extends Model
{
    protected $table = 'account_status_history';

    protected $fillable = [
        'user_id',
        'previous_status',
        'new_status',
        'reason',
        'effective_at',
        'changed_by',
        'residential_record_id',
    ];

    protected function casts(): array
    {
        return ['effective_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function residentialRecord(): BelongsTo
    {
        return $this->belongsTo(ResidentialRecord::class);
    }
}
