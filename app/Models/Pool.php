<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pool extends Model
{
    protected $fillable = [
        'name', 'description', 'owner_id', 'league_id', 'season',
        'settings', 'invite_code', 'is_public', 'is_active',
    ];

    protected $casts = [
        'settings'  => 'array',
        'is_public' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pool_members')
            ->withPivot(['total_points', 'previous_rank', 'current_rank', 'joined_at'])
            ->withTimestamps();
    }

    public function poolMembers(): HasMany
    {
        return $this->hasMany(PoolMember::class);
    }

    public function guesses(): HasMany
    {
        return $this->hasMany(Guess::class);
    }

    public function seasonForecasts(): HasMany
    {
        return $this->hasMany(SeasonForecast::class);
    }

    public function defaultSettings(): array
    {
        return [
            'scoring' => [
                'exact_score'      => 10,
                'winner_plus_diff' => 7,
                'winner_only'      => 5,
                'draw_not_exact'   => 4,
                'wrong'            => 0,
            ],
            'game_mode'               => 'classic',
            'max_members'             => 10,
            'joker_enabled'           => true,
            'long_term_bets_enabled'  => false,
            'round_weight_enabled'    => false,
            'round_weight_start'      => 30,
            'round_weight_multiplier' => 1.5,
            // Prognóstico de temporada
            'forecast_enabled'        => false,
            'forecast_deadline_at'    => null,
            'forecast_points'         => [
                'champion'        => 50,
                'top4'            => 10,
                'relegated'       => 10,
                'top_scorer_team' => 20,
                'best_attack'     => 15,
                'best_defense'    => 15,
                'finalist'        => 20,
            ],
        ];
    }

    public function forecastDeadlinePassed(): bool
    {
        $deadline = $this->settings['forecast_deadline_at'] ?? null;
        return $deadline !== null && now()->isAfter($deadline);
    }
}
