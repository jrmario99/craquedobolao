<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guess extends Model
{
    protected $fillable = [
        'user_id', 'fixture_id', 'pool_id',
        'home_guess', 'away_guess',
        'points_earned', 'points_breakdown',
        'is_joker', 'is_locked', 'locked_at',
    ];

    protected $casts = [
        'is_joker' => 'boolean',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
        'points_breakdown' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }
}
