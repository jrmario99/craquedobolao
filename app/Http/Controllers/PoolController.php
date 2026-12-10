<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\Fixture;
use App\Models\Guess;
use App\Jobs\UpdateRankingCacheJob;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PoolController extends Controller
{
    /** Lista de bolões do usuário */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $ownedPools = Pool::with(['league:id,name,logo_url', 'poolMembers'])
            ->where('owner_id', $user->id)
            ->where('is_active', true)
            ->get();

        $memberPools = Pool::with(['league:id,name,logo_url', 'poolMembers'])
            ->whereHas('poolMembers', fn ($q) => $q->where('user_id', $user->id))
            ->where('owner_id', '!=', $user->id)
            ->where('is_active', true)
            ->get();

        return Inertia::render('Pools/Index', [
            'ownedPools'  => $ownedPools->map(fn ($p) => $this->formatPool($p, $user->id)),
            'memberPools' => $memberPools->map(fn ($p) => $this->formatPool($p, $user->id)),
            'canCreate'   => $user->is_vip || $ownedPools->count() < 1,
        ]);
    }

    /** Formulário de criação */
    public function create(Request $request): Response
    {
        $user = $request->user();

        // Free: apenas 1 bolão ativo
        if (! $user->is_vip && Pool::where('owner_id', $user->id)->where('is_active', true)->count() >= 1) {
            return Inertia::render('Pools/LimitReached');
        }

        $leagues = League::where('is_active', true)->get(['id', 'name', 'logo_url', 'country', 'current_season']);

        return Inertia::render('Pools/Create', [
            'leagues' => $leagues,
        ]);
    }

    /** Salva novo bolão */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->is_vip && Pool::where('owner_id', $user->id)->where('is_active', true)->count() >= 1) {
            return back()->with('error', 'Usuários Free só podem ter 1 bolão ativo. Assine o VIP para criar ilimitados!');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:60',
            'description' => 'nullable|string|max:250',
            'league_id'   => 'required|integer|exists:leagues,id',
            'season'      => 'required|string|max:10',
            'game_mode'   => 'required|in:classic,shooter,retranqueiro',
            'max_members' => 'nullable|integer|min:2|max:500',
            'scoring'     => 'nullable|array:exact_score,winner_plus_diff,winner_only,draw_not_exact,wrong',
            'scoring.*'   => 'integer|min:0|max:100',
            // Prognóstico de temporada
            'forecast_enabled'               => 'nullable|boolean',
            'forecast_points'                => 'nullable|array',
            'forecast_points.champion'       => 'nullable|integer|min:0|max:500',
            'forecast_points.top4'           => 'nullable|integer|min:0|max:500',
            'forecast_points.relegated'      => 'nullable|integer|min:0|max:500',
            'forecast_points.top_scorer_team'=> 'nullable|integer|min:0|max:500',
            'forecast_points.best_attack'    => 'nullable|integer|min:0|max:500',
            'forecast_points.best_defense'   => 'nullable|integer|min:0|max:500',
            'forecast_points.finalist'       => 'nullable|integer|min:0|max:500',
        ]);

        $defaultSettings = (new Pool)->defaultSettings();
        $forecastEnabled = (bool) ($validated['forecast_enabled'] ?? false);

        // Calcula prazo do prognóstico baseado nos fixtures já importados
        $forecastDeadlineAt = null;
        if ($forecastEnabled) {
            $league = League::find($validated['league_id']);
            $season = (int) $validated['season'];
            $forecastDeadlineAt = $this->calculateForecastDeadline($league, $season);
        }

        // Mescla pontos do prognóstico com defaults
        $forecastPoints = array_merge(
            $defaultSettings['forecast_points'],
            $validated['forecast_points'] ?? []
        );

        $pool = Pool::create([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'owner_id'    => $user->id,
            'league_id'   => $validated['league_id'],
            'season'      => $validated['season'],
            'invite_code' => Str::random(8),
            'is_public'   => false,
            'is_active'   => true,
            'settings'    => array_merge($defaultSettings, [
                'game_mode'            => $validated['game_mode'],
                'max_members'          => $user->is_vip ? ($validated['max_members'] ?? null) : 10,
                'scoring'              => array_merge($defaultSettings['scoring'], $validated['scoring'] ?? []),
                'forecast_enabled'     => $forecastEnabled,
                'forecast_deadline_at' => $forecastDeadlineAt?->toIso8601String(),
                'forecast_points'      => $forecastPoints,
            ]),
        ]);

        // Criador entra automaticamente
        PoolMember::create([
            'pool_id'  => $pool->id,
            'user_id'  => $user->id,
            'joined_at'=> now(),
        ]);

        return redirect()->route('pools.show', $pool)
            ->with('success', 'Bolão criado! Compartilhe o link de convite com seus amigos.');
    }

    /** Exibe um bolão */
    public function show(Request $request, Pool $pool): Response
    {
        $this->authorizePoolAccess($request->user(), $pool);

        $pool->load(['league:id,name,logo_url', 'owner:id,name,handle,avatar_url']);

        $user        = $request->user();
        $memberCount = $pool->poolMembers()->count();
        $isOwner     = $pool->owner_id === $user->id;
        $inviteUrl   = route('pools.join', $pool->invite_code);

        // ── Ranking ──────────────────────────────────────────────────────────
        $members = PoolMember::with('user:id,name,handle,avatar_url,is_vip')
            ->where('pool_id', $pool->id)
            ->orderByDesc('total_points')
            ->get();

        $memberIds = $members->pluck('user_id');

        // ── Stats por membro (acertos em cheio, vencedor, campeão de rodada) ─
        $scoringConfig = array_merge([
            'exact_score'      => 10,
            'winner_plus_diff' => 7,
            'winner_only'      => 5,
            'draw_not_exact'   => 4,
            'wrong'            => 0,
        ], $pool->settings['scoring'] ?? []);

        $exactPts  = (int) $scoringConfig['exact_score'];
        $winnerPts = [(int) $scoringConfig['winner_plus_diff'], (int) $scoringConfig['winner_only']];

        // Todos os palpites do bolão com pontos calculados
        $allPoolGuesses = Guess::where('pool_id', $pool->id)
            ->whereIn('user_id', $memberIds)
            ->whereNotNull('points_earned')
            ->with('fixture:id,round')
            ->get();

        // Exact / winner por usuário (via points_breakdown.base)
        $statsPerUser = $allPoolGuesses->groupBy('user_id')->map(function ($guesses) use ($exactPts, $winnerPts) {
            $exact  = $guesses->filter(fn ($g) =>
                isset($g->points_breakdown['base']) && (int) $g->points_breakdown['base'] === $exactPts
            )->count();
            $winner = $guesses->filter(fn ($g) =>
                isset($g->points_breakdown['base']) && in_array((int) $g->points_breakdown['base'], $winnerPts)
            )->count();
            return ['exact' => $exact, 'winner' => $winner];
        });

        // Pontos por rodada → identifica campeão de cada rodada
        $roundWinsCount = array_fill_keys($memberIds->toArray(), 0);
        $roundsWithData = $allPoolGuesses
            ->filter(fn ($g) => $g->fixture?->round !== null)
            ->groupBy(fn ($g) => $g->fixture->round);

        // Para cada rodada: soma pontos, elege campeão(ões)
        $roundsRankingRaw = [];
        foreach ($roundsWithData as $round => $guesses) {
            $pointsPerUser = $guesses->groupBy('user_id')->map(fn ($ug) => $ug->sum('points_earned'));
            $maxPts        = $pointsPerUser->max();
            $champions     = $maxPts > 0
                ? $pointsPerUser->filter(fn ($p) => $p === $maxPts)->keys()->values()->toArray()
                : [];

            foreach ($champions as $uid) {
                if (array_key_exists($uid, $roundWinsCount)) {
                    $roundWinsCount[$uid]++;
                }
            }

            // Ranking desta rodada
            $entries = $members->map(function ($member) use ($pointsPerUser, $champions) {
                return [
                    'user_id'     => $member->user_id,
                    'name'        => $member->user->name,
                    'handle'      => $member->user->handle,
                    'avatar_url'  => $member->user->avatar_url,
                    'is_vip'      => $member->user->is_vip,
                    'points'      => $pointsPerUser->get($member->user_id, 0),
                    'is_champion' => in_array($member->user_id, $champions),
                ];
            })
            ->sortByDesc('points')
            ->values()
            ->map(function ($entry, $index) {
                $entry['rank'] = $index + 1;
                return $entry;
            })
            ->values()
            ->toArray();

            // Núm. da rodada para ordenar
            preg_match('/(\d+)$/', $round, $m);
            $roundsRankingRaw[$round] = [
                'round'   => $round,
                'num'     => (int) ($m[1] ?? 0),
                'entries' => $entries,
            ];
        }

        // Ordena rodadas do mais antigo ao mais recente
        usort($roundsRankingRaw, fn ($a, $b) => $a['num'] <=> $b['num']);

        // Enriquece ranking geral com stats
        $ranking = $members->map(function (PoolMember $member, int $index) use ($statsPerUser, $roundWinsCount) {
            $uid = $member->user_id;
            return [
                'rank'          => $index + 1,
                'user_id'       => $uid,
                'name'          => $member->user->name,
                'handle'        => $member->user->handle,
                'avatar_url'    => $member->user->avatar_url,
                'is_vip'        => $member->user->is_vip,
                'total_points'  => $member->total_points,
                'current_rank'  => $member->current_rank ?? $index + 1,
                'previous_rank' => $member->previous_rank,
                'exact_count'   => $statsPerUser->get($uid, ['exact' => 0])['exact'],
                'winner_count'  => $statsPerUser->get($uid, ['winner' => 0])['winner'],
                'round_wins'    => $roundWinsCount[$uid] ?? 0,
            ];
        })->values();

        // ── Palpites da rodada atual ──────────────────────────────────────────
        $league = $pool->league;
        $season = $pool->season;

        // Todas as rodadas para navegação
        $rounds = Fixture::where('league_id', $league->id)
            ->where('season', $season)
            ->select('round', DB::raw('MIN(date) as first_date'))
            ->groupBy('round')
            ->orderBy('first_date')
            ->pluck('round');

        // Aceita rodada via query param; senão detecta automaticamente
        $selectedRound = $request->input('round');

        $currentRound = $selectedRound;

        if (! $currentRound) {
            $currentRound = Fixture::where('league_id', $league->id)
                ->where('season', $season)
                ->whereIn('status', ['NS', 'LIVE', 'HT'])
                ->orderBy('date')
                ->value('round');
        }

        if (! $currentRound) {
            $currentRound = Fixture::where('league_id', $league->id)
                ->where('season', $season)
                ->where('status', 'FT')
                ->orderByDesc('date')
                ->value('round');
        }

        $fixtures = $currentRound
            ? Fixture::where('league_id', $league->id)
                ->where('season', $season)
                ->where('round', $currentRound)
                ->orderBy('date')
                ->get()
            : collect();

        $fixtureIds = $fixtures->pluck('id');
        $allGuesses = Guess::whereIn('fixture_id', $fixtureIds)
            ->whereIn('user_id', $memberIds)
            ->where('pool_id', $pool->id)
            ->get()
            ->groupBy('fixture_id');

        $palpitesData = $fixtures->map(function (Fixture $fixture) use ($allGuesses, $members, $user) {
            $guessesForFixture = $allGuesses->get($fixture->id, collect());
            $myGuess           = $guessesForFixture->firstWhere('user_id', $user->id);
            $isLocked          = $fixture->isLocked();

            // Consenso: distribuição dos palpites do bolão (home/draw/away)
            $totalGuesses = $guessesForFixture->count();
            $consensus    = null;
            if ($totalGuesses > 0) {
                $homeWins  = $guessesForFixture->filter(fn ($g) => $g->home_guess > $g->away_guess)->count();
                $draws     = $guessesForFixture->filter(fn ($g) => $g->home_guess === $g->away_guess)->count();
                $awayWins  = $guessesForFixture->filter(fn ($g) => $g->home_guess < $g->away_guess)->count();
                $consensus = [
                    'home'  => round($homeWins / $totalGuesses * 100),
                    'draw'  => round($draws    / $totalGuesses * 100),
                    'away'  => round($awayWins / $totalGuesses * 100),
                    'total' => $totalGuesses,
                ];
            }

            return [
                'id'               => $fixture->id,
                'round'            => $fixture->round,
                'home_team_name'   => $fixture->home_team_name,
                'home_team_logo'   => $fixture->home_team_logo,
                'away_team_name'   => $fixture->away_team_name,
                'away_team_logo'   => $fixture->away_team_logo,
                'home_score'       => $fixture->home_score,
                'away_score'       => $fixture->away_score,
                'date'             => $fixture->date->toIso8601String(),
                'status'           => $fixture->status,
                'is_locked'        => $isLocked,
                'elapsed_minutes'  => $fixture->elapsed_minutes ?? null,
                'is_hot_visible'   => false,
                'probabilities'    => null,
                'consensus'        => $consensus,
                'guess_count'      => $guessesForFixture->count(),
                'member_count'     => $members->count(),
                'guess'            => $myGuess ? [
                    'home_guess'   => $myGuess->home_guess,
                    'away_guess'   => $myGuess->away_guess,
                    'is_joker'     => (bool) $myGuess->is_joker,
                    'points_earned'=> $myGuess->points_earned,
                ] : null,
                // Só revela palpites alheios após o lock
                'guesses' => $isLocked
                    ? $guessesForFixture->map(fn ($g) => [
                        'user_id'      => $g->user_id,
                        'name'         => $members->firstWhere('user_id', $g->user_id)?->user?->name ?? '?',
                        'home_guess'   => $g->home_guess,
                        'away_guess'   => $g->away_guess,
                        'points_earned'=> $g->points_earned,
                    ])->values()
                    : [],
            ];
        })->values();

        // ── Tabela de classificação (calculada dos jogos finalizados) ────────
        $finishedFixtures = Fixture::where('league_id', $league->id)
            ->where('season', $season)
            ->where('status', 'FT')
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->get(['home_team_name', 'home_team_logo', 'away_team_name', 'away_team_logo',
                   'home_score', 'away_score']);

        $teamsMap = [];
        foreach ($finishedFixtures as $fx) {
            $hs = $fx->home_score;
            $as = $fx->away_score;

            foreach ([
                ['name' => $fx->home_team_name, 'logo' => $fx->home_team_logo, 'gf' => $hs, 'gc' => $as],
                ['name' => $fx->away_team_name, 'logo' => $fx->away_team_logo, 'gf' => $as, 'gc' => $hs],
            ] as $side) {
                $key  = $side['name'];
                $gf   = $side['gf'];
                $gc   = $side['gc'];
                $win  = $gf > $gc;
                $draw = $gf === $gc;
                $loss = $gf < $gc;

                if (! isset($teamsMap[$key])) {
                    $teamsMap[$key] = [
                        'name' => $key,
                        'logo' => $side['logo'],
                        'pj'   => 0, 'v' => 0, 'e' => 0, 'd' => 0,
                        'gp'   => 0, 'gc' => 0, 'sg' => 0, 'pts' => 0,
                    ];
                }

                $teamsMap[$key]['pj']  += 1;
                $teamsMap[$key]['gp']  += $gf;
                $teamsMap[$key]['gc']  += $gc;
                $teamsMap[$key]['sg']  += ($gf - $gc);
                if ($win)  { $teamsMap[$key]['v']   ++; $teamsMap[$key]['pts'] += 3; }
                if ($draw) { $teamsMap[$key]['e']   ++; $teamsMap[$key]['pts'] += 1; }
                if ($loss) { $teamsMap[$key]['d']   ++; }
            }
        }

        // Ordena: pts desc → v desc → sg desc → gp desc
        usort($teamsMap, function ($a, $b) {
            if ($b['pts'] !== $a['pts']) return $b['pts'] <=> $a['pts'];
            if ($b['v']   !== $a['v'])   return $b['v']   <=> $a['v'];
            if ($b['sg']  !== $a['sg'])  return $b['sg']  <=> $a['sg'];
            return $b['gp'] <=> $a['gp'];
        });

        $standings = array_values(array_map(function ($team, $pos) {
            $team['pos'] = $pos + 1;
            return $team;
        }, $teamsMap, array_keys($teamsMap)));

        return Inertia::render('Pools/Show', [
            'pool' => [
                'id'                   => $pool->id,
                'name'                 => $pool->name,
                'description'          => $pool->description,
                'invite_code'          => $pool->invite_code,
                'invite_url'           => $inviteUrl,
                'is_active'            => $pool->is_active,
                'settings'             => $pool->settings,
                'season'               => $pool->season,
                'league'               => $pool->league,
                'owner'                => $pool->owner,
                'member_count'         => $memberCount,
                'is_owner'             => $isOwner,
                'game_mode'            => $pool->settings['game_mode'] ?? 'classic',
                'scoring'              => $pool->settings['scoring'] ?? [],
                'max_members'          => $pool->settings['max_members'] ?? null,
                'forecast_enabled'     => (bool) ($pool->settings['forecast_enabled'] ?? false),
                'forecast_deadline_at' => $pool->settings['forecast_deadline_at'] ?? null,
                'forecast_points'      => $pool->settings['forecast_points'] ?? [],
            ],
            'ranking'        => $ranking,
            'palpites'       => $palpitesData,
            'rounds'         => $rounds,
            'roundsRanking'  => array_values($roundsRankingRaw),
            'standings'      => $standings,
            'currentRound'   => $currentRound,
            'currentUserId'  => $user->id,
        ]);
    }

    /** Entra no bolão via invite_code */
    public function join(Request $request, string $inviteCode): RedirectResponse
    {
        $pool = Pool::where('invite_code', $inviteCode)->where('is_active', true)->firstOrFail();
        $user = $request->user();

        // Verifica se já é membro
        if (PoolMember::where('pool_id', $pool->id)->where('user_id', $user->id)->exists()) {
            return redirect()->route('pools.show', $pool)->with('info', 'Você já é membro deste bolão.');
        }

        // Verifica limite de membros
        $maxMembers = $pool->settings['max_members'] ?? null;
        $currentCount = $pool->poolMembers()->count();

        if ($maxMembers && $currentCount >= $maxMembers) {
            return back()->with('error', "Este bolão atingiu o limite de {$maxMembers} membros.");
        }

        PoolMember::create([
            'pool_id'      => $pool->id,
            'user_id'      => $user->id,
            'joined_at'    => now(),
            // quem saiu e voltou recupera os pontos dos palpites que já tinha feito
            'total_points' => Guess::where('pool_id', $pool->id)->where('user_id', $user->id)->sum('points_earned'),
        ]);

        return redirect()->route('pools.show', $pool)->with('success', "Você entrou no bolão \"{$pool->name}\"!");
    }

    /** Membro (não dono) sai do bolão. Os palpites ficam guardados caso volte pelo convite. */
    public function leave(Request $request, Pool $pool): RedirectResponse
    {
        $user = $request->user();

        if ($pool->owner_id === $user->id) {
            return back()->with('error', 'O dono não pode sair. Encerre o bolão.');
        }

        PoolMember::where('pool_id', $pool->id)->where('user_id', $user->id)->delete();
        UpdateRankingCacheJob::dispatch($pool->id);

        return redirect()->route('pools.index')->with('success', "Você saiu do bolão \"{$pool->name}\".");
    }

    /** Encerra (desativa) um bolão */
    public function destroy(Request $request, Pool $pool): RedirectResponse
    {
        if ($pool->owner_id !== $request->user()->id) {
            abort(403);
        }

        $pool->update(['is_active' => false]);

        return redirect()->route('pools.index')->with('success', 'Bolão encerrado.');
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Calcula a data-limite para apostas de prognóstico.
     * LEAGUE: data do último jogo da rodada = floor(total_rounds * 0.25).
     * CUP: data do último jogo do GROUP_STAGE (ou primeira fase se não houver grupos).
     */
    private function calculateForecastDeadline(League $league, int $season): ?Carbon
    {
        if (strtoupper($league->type ?? '') === 'CUP') {
            // Última partida do GROUP_STAGE
            $deadline = Fixture::where('league_id', $league->id)
                ->where('season', $season)
                ->where('round', 'like', 'GROUP%')
                ->max('date');

            if (! $deadline) {
                // Sem grupo: última partida da primeira fase existente
                $firstRound = Fixture::where('league_id', $league->id)
                    ->where('season', $season)
                    ->orderBy('date')
                    ->value('round');

                $deadline = $firstRound
                    ? Fixture::where('league_id', $league->id)
                        ->where('season', $season)
                        ->where('round', $firstRound)
                        ->max('date')
                    : null;
            }

            return $deadline ? Carbon::parse($deadline) : null;
        }

        // LEAGUE: floor(total_rounds * 0.25)
        $rounds = Fixture::where('league_id', $league->id)
            ->where('season', $season)
            ->distinct()
            ->pluck('round');

        $maxRound = $rounds
            ->map(fn ($r) => (int) preg_replace('/\D/', '', $r))
            ->filter()
            ->max();

        if (! $maxRound) {
            return null;
        }

        $deadlineRound = (int) floor($maxRound * 0.25);

        $deadline = Fixture::where('league_id', $league->id)
            ->where('season', $season)
            ->where('round', 'like', "% {$deadlineRound}")
            ->max('date');

        return $deadline ? Carbon::parse($deadline) : null;
    }

    private function authorizePoolAccess($user, Pool $pool): void
    {
        $isMember = PoolMember::where('pool_id', $pool->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember && $pool->owner_id !== $user->id) {
            abort(403, 'Você não é membro deste bolão.');
        }
    }

    private function formatPool(Pool $pool, int $userId): array
    {
        return [
            'id'           => $pool->id,
            'name'         => $pool->name,
            'league'       => $pool->league,
            'season'       => $pool->season,
            'member_count' => $pool->poolMembers->count(),
            'invite_code'  => $pool->invite_code,
            'invite_url'   => route('pools.join', $pool->invite_code),
            'settings'     => $pool->settings,
        ];
    }
}
