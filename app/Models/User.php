<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, Billable;

    protected $fillable = [
        'name', 'email', 'password',
        'handle', 'provider', 'provider_id', 'avatar_url',
        'favorite_team_id', 'push_subscription',
        // is_vip, vip_expires_at e x1_* ficam fora de propósito: só o sistema altera (forceFill/increment).
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'vip_expires_at' => 'datetime',
            'password' => 'hashed',
            'is_vip' => 'boolean',
        ];
    }

    public function favoriteTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'favorite_team_id');
    }

    public function guesses(): HasMany
    {
        return $this->hasMany(Guess::class);
    }

    public function ownedPools(): HasMany
    {
        return $this->hasMany(Pool::class, 'owner_id');
    }

    public function pools(): BelongsToMany
    {
        return $this->belongsToMany(Pool::class, 'pool_members')
            ->withPivot(['total_points', 'previous_rank', 'current_rank', 'joined_at'])
            ->withTimestamps();
    }

    public function challengesAsChallenger(): HasMany
    {
        return $this->hasMany(Challenge::class, 'challenger_id');
    }

    public function challengesAsChallenged(): HasMany
    {
        return $this->hasMany(Challenge::class, 'challenged_id');
    }

    public function isActiveVip(): bool
    {
        return $this->is_vip && ($this->vip_expires_at === null || $this->vip_expires_at->isFuture());
    }

    /**
     * Gera um @handle único a partir do nome.
     * Ex: "Mario Silva" → "mario4821"
     */
    public static function generateHandle(string $name): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', trim($name))[0]));
        $base = $base ?: 'user';

        do {
            $handle = $base . rand(1000, 9999);
        } while (static::where('handle', $handle)->exists());

        return $handle;
    }
}
