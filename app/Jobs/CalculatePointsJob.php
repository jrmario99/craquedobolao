<?php

namespace App\Jobs;

use App\Jobs\LiquidateChallengesJob;
use App\Models\Fixture;
use App\Models\Guess;
use App\Models\PoolMember;
use App\Services\PointsCalculatorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalculatePointsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $fixtureId)
    {
        // Fila definida aqui: tipar $queue na classe conflita com o trait Queueable (erro fatal).
        $this->onQueue('points');
    }

    public function handle(PointsCalculatorService $calculator): void
    {
        $affectedPoolIds = collect();
        $notifications   = [];

        // Tudo numa transação com o jogo travado: um retry ou um job duplicado não soma pontos duas vezes.
        $fixture = DB::transaction(function () use ($calculator, &$affectedPoolIds, &$notifications) {
            $fixture = Fixture::lockForUpdate()->findOrFail($this->fixtureId);

            if ($fixture->points_processed) {
                Log::info("CalculatePointsJob: fixture {$this->fixtureId} já processada, ignorando.");
                return null;
            }

            if ($fixture->status !== 'FT') {
                Log::warning("CalculatePointsJob: fixture {$this->fixtureId} com status {$fixture->status}, aguardando FT.");
                return null;
            }

            Guess::with(['pool'])
                ->where('fixture_id', $this->fixtureId)
                ->chunkById(100, function ($guesses) use ($fixture, $calculator, &$affectedPoolIds, &$notifications) {
                    foreach ($guesses as $guess) {
                        $breakdown = $calculator->calculate($guess, $fixture, $guess->pool);
                        $points    = $breakdown['total'];
                        // Soma só a diferença: reprocessar (--force) corrige em vez de duplicar.
                        $delta     = $points - (int) $guess->points_earned;

                        $guess->update([
                            'points_earned'    => $points,
                            'points_breakdown' => $breakdown,
                        ]);

                        if ($guess->pool_id) {
                            $affectedPoolIds->push($guess->pool_id);

                            if ($delta !== 0) {
                                PoolMember::where('pool_id', $guess->pool_id)
                                    ->where('user_id', $guess->user_id)
                                    ->increment('total_points', $delta);
                            }
                        }

                        $notifications[] = [$guess->user_id, $points];
                    }
                });

            $fixture->update([
                'points_processed'    => true,
                'points_processed_at' => now(),
            ]);

            return $fixture;
        });

        if (! $fixture) {
            return;
        }

        foreach ($notifications as [$userId, $points]) {
            $emoji = $points >= 10 ? '🎯' : ($points >= 5 ? '✅' : '❌');
            SendPushNotificationJob::dispatch(
                $userId,
                "{$emoji} Jogo pontuado!",
                "{$fixture->home_team_name} {$fixture->home_score}×{$fixture->away_score} {$fixture->away_team_name} — você fez {$points} pts",
                ['url' => '/dashboard']
            );
        }

        $affectedPoolIds->unique()->each(fn (int $poolId) => UpdateRankingCacheJob::dispatch($poolId));

        // Liquida desafios X1 vinculados a este jogo
        LiquidateChallengesJob::dispatch($this->fixtureId);

        Log::info("CalculatePointsJob: fixture {$this->fixtureId} processada.");
    }
}
