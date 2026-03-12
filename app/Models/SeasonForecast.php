<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonForecast extends Model
{
    protected $fillable = [
        'pool_id', 'user_id', 'league_id', 'season',
        'type', 'team_id', 'position',
        'points_awarded', 'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'position'    => 'integer',
    ];

    // Tipos válidos por tipo de liga
    public const LEAGUE_TYPES = [
        'champion', 'top4', 'relegated',
        'top_scorer_team', 'best_attack', 'best_defense',
    ];

    public const CUP_TYPES = [
        'champion', 'finalist', 'top_scorer_team',
    ];

    // Labels amigáveis
    public const LABELS = [
        'champion'        => 'Campeão',
        'top4'            => 'Top 4',
        'relegated'       => 'Rebaixado',
        'top_scorer_team' => 'Time do Artilheiro',
        'best_attack'     => 'Melhor Ataque',
        'best_defense'    => 'Melhor Defesa',
        'finalist'        => 'Finalista',
    ];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
