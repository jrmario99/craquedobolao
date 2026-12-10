<?php

namespace App\Models;

use App\Events\MatchFinished;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fixture extends Model
{
    protected $fillable = [
        'api_id', 'league_id', 'season', 'round', 'date', 'timezone',
        'home_team_api_id', 'home_team_name', 'home_team_logo',
        'away_team_api_id', 'away_team_name', 'away_team_logo',
        'home_score', 'away_score', 'home_score_ht', 'away_score_ht',
        'status', 'elapsed_minutes', 'is_hot', 'probabilities',
        'points_processed', 'points_processed_at',
    ];

    protected $casts = [
        'date' => 'datetime',
        'points_processed_at' => 'datetime',
        'is_hot' => 'boolean',
        'points_processed' => 'boolean',
        'probabilities' => 'array',
    ];

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function guesses(): HasMany
    {
        return $this->hasMany(Guess::class);
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class);
    }

    /**
     * Efeitos de uma mudança de status vinda da API (vale para qualquer sync):
     * terminou → calcula pontos; cancelado → cancela desafios em aberto.
     * Retorna true se disparou o cálculo de pontos.
     */
    public function applyStatusChange(?string $oldStatus): bool
    {
        if ($oldStatus === $this->status) {
            return false;
        }

        if ($this->status === 'CANC') {
            Challenge::where('fixture_id', $this->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->update(['status' => 'cancelled']);
        }

        if ($this->status === 'FT' && ! $this->points_processed) {
            MatchFinished::dispatch($this);
            return true;
        }

        return false;
    }

    public function isLocked(): bool
    {
        return $this->is_locked || $this->date->subMinutes(5)->isPast();
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['NS', 'LIVE', 'HT']);
    }

    public function scopeFinished($query)
    {
        return $query->where('status', 'FT');
    }
}
