<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoolMember extends Model
{
    protected $fillable = [
        'pool_id', 'user_id', 'total_points', 'previous_rank', 'current_rank', 'joined_at',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
    ];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
