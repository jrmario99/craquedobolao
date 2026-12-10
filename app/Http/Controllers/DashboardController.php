<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\Pool;
use App\Models\PoolMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // ─── Bolões do usuário ───────────────────────────────────────────────
        $allPools = Pool::with(['league:id,name,logo_url', 'poolMembers'])
            ->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhereHas('poolMembers', fn ($q2) => $q2->where('user_id', $user->id));
            })
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get();

        $myPools = $allPools->map(function ($pool) use ($user) {
            $member = $pool->poolMembers->firstWhere('user_id', $user->id);
            return [
                'id'           => $pool->id,
                'name'         => $pool->name,
                'league_name'  => $pool->league?->name,
                'league_logo'  => $pool->league?->logo_url,
                'season'       => $pool->season,
                'member_count' => $pool->poolMembers->count(),
                'my_points'    => $member?->total_points ?? 0,
                'my_rank'      => $member?->current_rank,
                'is_owner'     => $pool->owner_id === $user->id,
            ];
        })->values();

        // ─── X1 pendentes (usuário foi desafiado por outra pessoa) ─────────
        $pendingChallenges = Challenge::where('challenged_id', $user->id)
            ->where('challenger_id', '!=', $user->id)
            ->where('status', 'pending')
            ->with(['challenger:id,name', 'fixture:id,home_team_name,away_team_name'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($c) => [
                'id'              => $c->id,
                'challenger_name' => $c->challenger->name,
                'fixture_label'   => $c->fixture
                    ? "{$c->fixture->home_team_name} x {$c->fixture->away_team_name}"
                    : null,
            ])->values();

        // ─── Palpites pendentes por bolão (próxima rodada de cada bolão) ────
        $pendingGuesses = [];
        foreach ($allPools->take(5) as $pool) {
            $nextFixture = Fixture::where('league_id', $pool->league_id)
                ->where('season', $pool->season)
                ->where('date', '>=', now()->startOfDay())
                ->orderBy('date')
                ->first();

            if (! $nextFixture) continue;

            $guessedIds = $user->guesses()
                ->where('pool_id', $pool->id)
                ->pluck('fixture_id');

            $fixtures = Fixture::where('league_id', $pool->league_id)
                ->where('season', $pool->season)
                ->where('round', $nextFixture->round)
                ->whereNotIn('id', $guessedIds)
                ->where('date', '>', now())
                ->orderBy('date')
                ->limit(3)
                ->get(['id', 'home_team_name', 'away_team_name', 'home_team_logo', 'away_team_logo', 'date', 'round']);

            if ($fixtures->isEmpty()) continue;

            $pendingGuesses[] = [
                'pool_id'   => $pool->id,
                'pool_name' => $pool->name,
                'round'     => $nextFixture->round,
                'fixtures'  => $fixtures->map(fn ($f) => [
                    'id'             => $f->id,
                    'home_team_name' => $f->home_team_name,
                    'home_team_logo' => $f->home_team_logo,
                    'away_team_name' => $f->away_team_name,
                    'away_team_logo' => $f->away_team_logo,
                    'date'           => $f->date->toIso8601String(),
                ])->values(),
            ];
        }

        // ─── X1: vitórias e histórico ────────────────────────────────────────
        $x1Wins = Challenge::where('winner_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $recentX1Wins = Challenge::where('winner_id', $user->id)
            ->where('status', 'completed')
            ->with(['challenger:id,name', 'challenged:id,name', 'fixture:id,home_team_name,away_team_name'])
            ->orderByDesc('completed_at')
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'id'           => $c->id,
                'loser_name'   => $c->challenger_id === $user->id
                    ? $c->challenged->name
                    : $c->challenger->name,
                'fixture_label' => $c->fixture
                    ? "{$c->fixture->home_team_name} x {$c->fixture->away_team_name}"
                    : null,
                'completed_at' => $c->completed_at?->toIso8601String(),
            ])->values();

        // ─── Rankings por bolão (top 5 de cada bolão) ────────────────────────
        $poolRankings = $allPools->map(function ($pool) use ($user) {
            $members = PoolMember::where('pool_id', $pool->id)
                ->with('user:id,name')
                ->orderByDesc('total_points')
                ->limit(5)
                ->get()
                ->map(fn ($m) => [
                    'user_name'    => $m->user->name,
                    'is_me'        => $m->user_id === $user->id,
                    'total_points' => $m->total_points ?? 0,
                    'current_rank' => $m->current_rank,
                ])->values();

            return [
                'pool_id'   => $pool->id,
                'pool_name' => $pool->name,
                'members'   => $members,
            ];
        })->values();

        return Inertia::render('Dashboard', [
            'myPools'           => $myPools,
            'pendingChallenges' => $pendingChallenges,
            'pendingGuesses'    => $pendingGuesses,
            'x1Wins'            => $x1Wins,
            'recentX1Wins'      => $recentX1Wins,
            'poolRankings'      => $poolRankings,
            'isVip'             => $user->isActiveVip(),
        ]);
    }
}
