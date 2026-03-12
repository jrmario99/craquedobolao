<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\SeasonForecast;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SeasonForecastController extends Controller
{
    /**
     * Retorna todos os prognósticos de um bolão agrupados por usuário.
     * Usado via fetch() no frontend (Sprint 6b).
     */
    public function index(Request $request, Pool $pool): JsonResponse
    {
        $this->authorizeMember($request->user(), $pool);

        $forecasts = SeasonForecast::with([
            'user:id,name,handle,avatar_url',
            'team:id,name,logo_url',
        ])
            ->where('pool_id', $pool->id)
            ->orderBy('type')
            ->orderBy('position')
            ->get();

        $grouped = $forecasts
            ->groupBy('user_id')
            ->map(fn ($userForecasts) => [
                'user'      => $userForecasts->first()->user,
                'forecasts' => $userForecasts->values(),
            ])
            ->values();

        // Times disponíveis para o picker (via api_id dos fixtures)
        $teams = Team::whereIn('api_id',
            Fixture::where('league_id', $pool->league_id)
                ->where('season', $pool->season)
                ->selectRaw('home_team_api_id')
                ->union(
                    Fixture::where('league_id', $pool->league_id)
                        ->where('season', $pool->season)
                        ->select('away_team_api_id')
                )
        )->orderBy('name')->get(['id', 'name', 'logo_url']);

        return response()->json([
            'data'             => $grouped,
            'forecast_types'   => $this->forecastTypesFor($pool),
            'deadline_at'      => $pool->settings['forecast_deadline_at'] ?? null,
            'forecast_points'  => $pool->settings['forecast_points'] ?? [],
            'teams'            => $teams,
        ]);
    }

    /**
     * Salva (upsert) os prognósticos do usuário autenticado para um bolão.
     * Recebe um array de apostas:
     * [{ type, team_id, position? }, ...]
     */
    public function store(Request $request, Pool $pool): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeMember($user, $pool);

        // Prognóstico habilitado?
        if (! ($pool->settings['forecast_enabled'] ?? false)) {
            return back()->with('error', 'Prognóstico não está habilitado neste bolão.');
        }

        // Prazo encerrado?
        $deadlineAt = $pool->settings['forecast_deadline_at'] ?? null;
        if ($deadlineAt && now()->isAfter($deadlineAt)) {
            return back()->with('error', 'O prazo para apostas de prognóstico já encerrou.');
        }

        $validTypes = $this->forecastTypesFor($pool);

        $validated = $request->validate([
            'forecasts'              => 'required|array|min:1',
            'forecasts.*.type'       => ['required', 'string', 'in:' . implode(',', $validTypes)],
            'forecasts.*.team_id'    => 'required|integer|exists:teams,id',
            'forecasts.*.position'   => 'nullable|integer|min:1|max:4',
        ]);

        foreach ($validated['forecasts'] as $item) {
            SeasonForecast::updateOrCreate(
                [
                    'pool_id'  => $pool->id,
                    'user_id'  => $user->id,
                    'type'     => $item['type'],
                    'position' => $item['position'] ?? null,
                ],
                [
                    'league_id' => $pool->league_id,
                    'season'    => (int) $pool->season,
                    'team_id'   => $item['team_id'],
                ]
            );
        }

        return back()->with('success', 'Prognóstico salvo!');
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function authorizeMember($user, Pool $pool): void
    {
        $isMember = PoolMember::where('pool_id', $pool->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember) {
            abort(403, 'Você não é membro deste bolão.');
        }
    }

    private function forecastTypesFor(Pool $pool): array
    {
        $leagueType = $pool->league->type ?? 'LEAGUE';

        return strtoupper($leagueType) === 'CUP'
            ? SeasonForecast::CUP_TYPES
            : SeasonForecast::LEAGUE_TYPES;
    }
}
