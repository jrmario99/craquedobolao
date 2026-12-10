<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Pool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PalpitesController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $leagueId = $request->input('league_id');
        $season   = $request->input('season');

        $activeLeagues = League::where('is_active', true)
            ->get(['id', 'name', 'logo_url', 'country', 'current_season']);

        if (! $leagueId && $activeLeagues->isNotEmpty()) {
            $leagueId = $activeLeagues->first()->id;
        }

        if (! $season) {
            $season = $activeLeagues->firstWhere('id', $leagueId)?->current_season ?? date('Y');
        }

        // Rodadas disponíveis
        $rounds = Fixture::when($leagueId, fn ($q) => $q->where('league_id', $leagueId))
            ->where('season', $season)
            ->select('round', DB::raw('MIN(date) as first_date'))
            ->groupBy('round')
            ->orderBy('first_date')
            ->pluck('round');

        // Rodada atual: prioriza pela DATA real, não pelo status da API
        // (evita abrir rodadas antigas cujo status ainda não foi sincronizado)
        $currentRound = $request->input('round');
        if (! $currentRound) {
            $base = Fixture::when($leagueId, fn ($q) => $q->where('league_id', $leagueId))
                ->where('season', $season);

            // 1) Jogo ao vivo agora
            $currentRound = (clone $base)
                ->whereIn('status', ['LIVE', 'HT'])
                ->orderBy('date')
                ->value('round');

            // 2) Rodada com jogo mais próximo de hoje (hoje ou futuro)
            if (! $currentRound) {
                $currentRound = (clone $base)
                    ->where('date', '>=', now()->startOfDay())
                    ->orderBy('date')
                    ->value('round');
            }

            // 3) Rodada do jogo mais recente já encerrado
            if (! $currentRound) {
                $currentRound = (clone $base)
                    ->where('date', '<', now()->startOfDay())
                    ->orderByDesc('date')
                    ->value('round');
            }

            $currentRound = $currentRound ?? $rounds->first();
        }

        // Fixtures da rodada
        $fixtures = Fixture::when($leagueId, fn ($q) => $q->where('league_id', $leagueId))
            ->where('season', $season)
            ->where('round', $currentRound)
            ->orderBy('date')
            ->get();

        $guesses = $user->guesses()
            ->whereIn('fixture_id', $fixtures->pluck('id'))
            ->whereNull('pool_id')
            ->get()
            ->keyBy('fixture_id');

        $fixturesData = $fixtures->map(function (Fixture $fixture) use ($guesses, $user) {
            $guess = $guesses->get($fixture->id);

            return [
                'id'               => $fixture->id,
                'home_team_name'   => $fixture->home_team_name,
                'home_team_logo'   => $fixture->home_team_logo,
                'home_team_api_id' => $fixture->home_team_api_id,
                'away_team_name'   => $fixture->away_team_name,
                'away_team_logo'   => $fixture->away_team_logo,
                'away_team_api_id' => $fixture->away_team_api_id,
                'home_score'       => $fixture->home_score,
                'away_score'       => $fixture->away_score,
                'date'             => $fixture->date->toIso8601String(),
                'status'           => $fixture->status,
                'elapsed_minutes'  => $fixture->elapsed_minutes,
                'is_locked'        => $fixture->isLocked(),
                'is_hot'           => $fixture->is_hot,
                'probabilities'    => $user->isActiveVip() ? $fixture->probabilities : null,
                'guess'            => $guess ? [
                    'id'            => $guess->id,
                    'home_guess'    => $guess->home_guess,
                    'away_guess'    => $guess->away_guess,
                    'is_joker'      => $guess->is_joker,
                    'points_earned' => $guess->points_earned,
                ] : null,
            ];
        });

        // Bolões do usuário para esta liga/temporada (para poder copiar palpites)
        $myPools = $leagueId
            ? Pool::whereHas('poolMembers', fn ($q) => $q->where('user_id', $user->id))
                ->where('league_id', $leagueId)
                ->where('season', $season)
                ->where('is_active', true)
                ->get(['id', 'name'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])
                ->values()
            : collect();

        return Inertia::render('Palpites/Index', [
            'leagues'      => $activeLeagues,
            'leagueId'     => $leagueId ? (int) $leagueId : null,
            'season'       => (string) $season,
            'rounds'       => $rounds->values(),
            'currentRound' => $currentRound,
            'fixtures'     => $fixturesData,
            'isVip'        => $user->isActiveVip(),
            'myPools'      => $myPools,
        ]);
    }
}
