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
        $fixture = Fixture::findOrFail($this->fixtureId);

        if ($fixture->points_processed) {
            Log::info("CalculatePointsJob: fixture {$this->fixtureId} já processada, ignorando.");
            return;
        }

        if ($fixture->status !== 'FT') {
            Log::warning("CalculatePointsJob: fixture {$this->fixtureId} com status {$fixture->status}, aguardando FT.");
            return;
        }

        $affectedPoolIds = collect();

        Guess::with(['pool'])
            ->where('fixture_id', $this->fixtureId)
            ->chunkById(100, function ($guesses) use ($fixture, $calculator, &$affectedPoolIds) {
                foreach ($guesses as $guess) {
                    $breakdown = $calculator->calculate($guess, $fixture, $guess->pool);

                    $guess->update([
                        'points_earned'    => $breakdown['total'],
                        'points_breakdown' => $breakdown,
                    ]);

                    if ($guess->pool_id) {
                        $affectedPoolIds->push($guess->pool_id);

                        PoolMember::where('pool_id', $guess->pool_id)
                            ->where('user_id', $guess->user_id)
                            ->increment('total_points', $breakdown['total']);
                    }

                    // Push: notifica usuário com sua pontuação
                    $points = $breakdown['total'];
                    $emoji  = $points >= 10 ? '🎯' : ($points >= 5 ? '✅' : '❌');
                    SendPushNotificationJob::dispatch(
                        $guess->user_id,
                        "{$emoji} Jogo pontuado!",
                        "{$fixture->home_team_name} {$fixture->home_score}×{$fixture->away_score} {$fixture->away_team_name} — você fez {$points} pts",
                        ['url' => '/dashboard']
                    )->onQueue('notifications');
                }
            });

        DB::table('fixtures')
            ->where('id', $this->fixtureId)
            ->update([
                'points_processed'    => true,
                'points_processed_at' => now(),
            ]);

        $affectedPoolIds->unique()->each(function (int $poolId) {
            UpdateRankingCacheJob::dispatch($poolId);
        });

        // Liquida desafios X1 vinculados a este jogo
        LiquidateChallengesJob::dispatch($this->fixtureId);

        Log::info("CalculatePointsJob: fixture {$this->fixtureId} processada.");
    }
}
