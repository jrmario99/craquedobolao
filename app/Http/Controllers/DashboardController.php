<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\League;
use App\Models\Pool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // ─── Bolões do usuário (dono + membro) ───────────────────────────────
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
                'invite_code'  => $pool->invite_code,
            ];
        })->values();

        // ─── Stats globais ──────────────────────────────────────────────────
        $totalPoints = $myPools->sum('my_points');
        $bestRank    = $myPools->whereNotNull('my_rank')->min('my_rank');
        $guessCount  = $user->guesses()->count();

        // ─── X1 pendentes (o usuário foi desafiado) ─────────────────────────
        $pendingChallenges = Challenge::where('challenged_id', $user->id)
            ->where('status', 'pending')
            ->with([
                'challenger:id,name,handle',
                'fixture:id,home_team_name,away_team_name,date',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($c) => [
                'id'              => $c->id,
                'challenger_name' => $c->challenger->name,
                'fixture_label'   => $c->fixture
                    ? "{$c->fixture->home_team_name} x {$c->fixture->away_team_name}"
                    : null,
                'fixture_date'    => $c->fixture?->date?->toIso8601String(),
                'condition_type'  => $c->condition_type,
            ])->values();

        // X1 ativos (aceitos, aguardando resultado)
        $activeChallenges = Challenge::where(function ($q) use ($user) {
                $q->where('challenger_id', $user->id)
                  ->orWhere('challenged_id', $user->id);
            })
            ->where('status', 'accepted')
            ->with([
                'challenger:id,name',
                'challenged:id,name',
                'fixture:id,home_team_name,away_team_name,date,status',
            ])
            ->orderByDesc('accepted_at')
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'id'               => $c->id,
                'opponent_name'    => $c->challenger_id === $user->id
                    ? $c->challenged->name
                    : $c->challenger->name,
                'fixture_label'    => $c->fixture
                    ? "{$c->fixture->home_team_name} x {$c->fixture->away_team_name}"
                    : null,
                'fixture_status'   => $c->fixture?->status,
                'condition_type'   => $c->condition_type,
                'is_challenger'    => $c->challenger_id === $user->id,
            ])->values();

        // ─── Próximos jogos sem palpite (avulso) ────────────────────────────
        $league = League::where('is_active', true)->first();
        $guessedIds = $user->guesses()->whereNull('pool_id')->pluck('fixture_id');

        $nextFixtures = Fixture::when($league, fn ($q) => $q
                ->where('league_id', $league->id)
                ->where('season', $league->current_season))
            ->where('status', 'NS')
            ->whereNotIn('id', $guessedIds)
            ->orderBy('date')
            ->limit(4)
            ->get()
            ->map(fn ($f) => [
                'id'             => $f->id,
                'home_team_name' => $f->home_team_name,
                'home_team_logo' => $f->home_team_logo,
                'away_team_name' => $f->away_team_name,
                'away_team_logo' => $f->away_team_logo,
                'date'           => $f->date->toIso8601String(),
                'round'          => $f->round,
            ])->values();

        return Inertia::render('Dashboard', [
            'myPools'           => $myPools,
            'totalPoints'       => (int) $totalPoints,
            'bestRank'          => $bestRank,
            'guessCount'        => (int) $guessCount,
            'pendingChallenges' => $pendingChallenges,
            'activeChallenges'  => $activeChallenges,
            'nextFixtures'      => $nextFixtures,
            'isVip'             => $user->isActiveVip(),
        ]);
    }
}
