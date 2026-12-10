<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Challenge extends Model
{
    protected $fillable = [
        'challenger_id', 'challenged_id', 'fixture_id', 'pool_id',
        'invite_token', 'is_public',
        'status', 'condition_type', 'terms',
        'counter_condition_type', 'counter_terms',
        'winner_id', 'accepted_at', 'completed_at',
    ];

    protected $casts = [
        'accepted_at'  => 'datetime',
        'completed_at' => 'datetime',
        'is_public'    => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Challenge $challenge) {
            if (empty($challenge->invite_token)) {
                $challenge->invite_token = (string) Str::uuid();
            }
        });
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    public function isPending(): bool   { return $this->status === 'pending'; }
    public function isAccepted(): bool  { return $this->status === 'accepted'; }
    public function isCompleted(): bool { return $this->status === 'completed'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }

    /** True if the associated fixture hasn't started yet (nem travou: 5 min antes) */
    public function canBeAccepted(): bool
    {
        return $this->isPending()
            && $this->fixture
            && $this->fixture->status === 'NS'
            && ! $this->fixture->isLocked();
    }

    /** Public invite URL (WhatsApp share) */
    public function inviteUrl(): string
    {
        return url('/x1/' . $this->invite_token);
    }

    // ── Relations ──────────────────────────────────────────────────────────────

    public function challenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'challenger_id');
    }

    public function challenged(): BelongsTo
    {
        return $this->belongsTo(User::class, 'challenged_id');
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }
}
