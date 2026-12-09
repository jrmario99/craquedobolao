<?php

namespace App\Jobs;

use App\Models\Challenge;
use App\Services\ChallengeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class LiquidateChallengesJob implements ShouldQueue
{
    use Queueable;

    public int    $tries = 3;

    public function __construct(public readonly int $fixtureId)
    {
        // Fila definida aqui: tipar $queue na classe conflita com o trait Queueable (erro fatal).
        $this->onQueue('points');
    }

    public function handle(ChallengeService $service): void
    {
        $challenges = Challenge::where('fixture_id', $this->fixtureId)
            ->whereIn('status', ['accepted', 'pending'])
            ->get();

        if ($challenges->isEmpty()) {
            return;
        }

        Log::info("LiquidateChallengesJob: liquidando {$challenges->count()} desafio(s) para fixture #{$this->fixtureId}");

        foreach ($challenges as $challenge) {
            $service->liquidate($challenge);
        }
    }
}
