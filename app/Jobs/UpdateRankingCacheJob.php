<?php

namespace App\Jobs;

use App\Events\RankingUpdated;
use App\Models\PoolMember;
use App\Services\RankingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class UpdateRankingCacheJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $poolId)
    {
        // Fila definida aqui: tipar $queue na classe conflita com o trait Queueable (erro fatal).
        $this->onQueue('rankings');
    }

    public function handle(RankingService $rankingService): void
    {
        $members = PoolMember::with('user:id,name,handle,avatar_url,is_vip')
            ->where('pool_id', $this->poolId)
            ->orderByDesc('total_points')
            ->get();

        $rank = 0;
        $previousPoints = null;
        $sameRankCount = 0;

        $entries = $members->map(function (PoolMember $member) use (&$rank, &$previousPoints, &$sameRankCount) {
            if ($member->total_points !== $previousPoints) {
                $rank += $sameRankCount + 1;
                $sameRankCount = 0;
            } else {
                $sameRankCount++;
            }

            $previousPoints = $member->total_points;

            $member->update([
                'previous_rank' => $member->current_rank,
                'current_rank'  => $rank,
            ]);

            return [
                'rank'         => $rank,
                'user_id'      => $member->user_id,
                'name'         => $member->user->name,
                'handle'       => $member->user->handle,
                'avatar_url'   => $member->user->avatar_url,
                'is_vip'       => $member->user->is_vip,
                'total_points' => $member->total_points,
                'previous_rank'=> $member->previous_rank,
            ];
        })->values()->all();

        $rankingService->updatePool($this->poolId, $entries);

        RankingUpdated::dispatch($this->poolId, array_slice($entries, 0, 10));

        Log::info("UpdateRankingCacheJob: pool {$this->poolId} ranking atualizado ({$members->count()} membros).");
    }
}
