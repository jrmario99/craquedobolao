<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use App\Models\PoolMember;
use App\Services\RankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RankingController extends Controller
{
    public function __construct(private readonly RankingService $rankingService)
    {
    }

    /** Página de ranking de um bolão */
    public function show(Request $request, Pool $pool): Response
    {
        $user = $request->user();

        $isMember = PoolMember::where('pool_id', $pool->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember && $pool->owner_id !== $user->id) {
            abort(403);
        }

        $pool->load('league:id,name,logo_url');

        // Tenta servir do Redis primeiro
        $ranking = $this->rankingService->getPoolRanking($pool->id);

        // Se Redis estiver vazio (ex: primeiro acesso), lê do banco e popula
        if (empty($ranking)) {
            $ranking = $this->buildRankingFromDb($pool->id);
        }

        $userRank = $this->rankingService->getUserRank($pool->id, $user->id);

        return Inertia::render('Rankings/Show', [
            'pool'          => [
                'id'     => $pool->id,
                'name'   => $pool->name,
                'league' => $pool->league,
                'season' => $pool->season,
            ],
            'ranking'       => $ranking,
            'currentUserId' => $user->id,
            'userRank'      => $userRank,
        ]);
    }

    /** Endpoint JSON para atualização em tempo real via polling / Echo */
    public function data(Request $request, Pool $pool): JsonResponse
    {
        $user = $request->user();

        $isMember = PoolMember::where('pool_id', $pool->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember && $pool->owner_id !== $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $ranking = $this->rankingService->getPoolRanking($pool->id);

        if (empty($ranking)) {
            $ranking = $this->buildRankingFromDb($pool->id);
        }

        return response()->json([
            'ranking'  => $ranking,
            'user_rank'=> $this->rankingService->getUserRank($pool->id, $user->id),
        ]);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function buildRankingFromDb(int $poolId): array
    {
        $members = PoolMember::with('user:id,name,handle,avatar_url,is_vip')
            ->where('pool_id', $poolId)
            ->orderByDesc('total_points')
            ->get();

        return $members->map(function (PoolMember $member, int $index) {
            return [
                'rank'          => $index + 1,
                'user_id'       => $member->user_id,
                'name'          => $member->user->name,
                'handle'        => $member->user->handle,
                'avatar_url'    => $member->user->avatar_url,
                'is_vip'        => $member->user->is_vip,
                'total_points'  => $member->total_points,
                'current_rank'  => $member->current_rank ?? $index + 1,
                'previous_rank' => $member->previous_rank,
            ];
        })->values()->all();
    }
}
