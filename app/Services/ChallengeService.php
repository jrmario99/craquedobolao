<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\Guess;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChallengeService
{
    public function __construct(
        private readonly PointsCalculatorService $calculator
    ) {}

    /**
     * Liquida um desafio após o jogo ser finalizado.
     * Compara os pontos calculados dos dois palpites e define o vencedor.
     */
    public function liquidate(Challenge $challenge): void
    {
        // Trava a linha: dois jobs para o mesmo jogo não podem contar a vitória duas vezes.
        DB::transaction(function () use ($challenge) {
            $locked = Challenge::lockForUpdate()->find($challenge->id);

            if ($locked) {
                $this->liquidateLocked($locked);
            }
        });
    }

    private function liquidateLocked(Challenge $challenge): void
    {
        if (! $this->canLiquidate($challenge)) {
            Log::warning("ChallengeService: desafio #{$challenge->id} não pode ser liquidado (status={$challenge->status}).");
            return;
        }

        $fixture = $challenge->fixture;

        if ($fixture->status !== 'FT') {
            Log::warning("ChallengeService: fixture #{$fixture->id} não está FT ainda.");
            return;
        }

        // Busca palpites dos dois jogadores (sem pool_id — desafio é independente)
        $challengerGuess = $this->findGuess($challenge->challenger_id, $fixture->id);
        $challengedGuess = $this->findGuess($challenge->challenged_id, $fixture->id);

        // Se um dos dois não palpitou, esse perde por WO
        if (! $challengerGuess) {
            $this->concludeChallenge($challenge, $challenge->challenged_id);
            Log::info("ChallengeService: desafio #{$challenge->id} — desafiante sem palpite. WO para desafiado.");
            return;
        }

        if (! $challengedGuess) {
            $this->concludeChallenge($challenge, $challenge->challenger_id);
            Log::info("ChallengeService: desafio #{$challenge->id} — desafiado sem palpite. WO para desafiante.");
            return;
        }

        // Calcula pontos de cada um (sem pool — apenas pontos base)
        $challengerResult = $this->calculator->calculate($challengerGuess, $fixture, null);
        $challengedResult = $this->calculator->calculate($challengedGuess, $fixture, null);

        $challengerPoints = $challengerResult['total'];
        $challengedPoints = $challengedResult['total'];

        $winnerId = null;

        if ($challengerPoints > $challengedPoints) {
            $winnerId = $challenge->challenger_id;
        } elseif ($challengedPoints > $challengerPoints) {
            $winnerId = $challenge->challenged_id;
        }
        // Se igual → empate ($winnerId permanece null)

        $this->concludeChallenge($challenge, $winnerId);

        Log::info(sprintf(
            "ChallengeService: desafio #%d liquidado. Desafiante=%d pts, Desafiado=%d pts. Vencedor=%s",
            $challenge->id,
            $challengerPoints,
            $challengedPoints,
            $winnerId ?? 'EMPATE'
        ));
    }

    private function canLiquidate(Challenge $challenge): bool
    {
        return $challenge->status === 'accepted';
    }

    private function findGuess(int $userId, int $fixtureId): ?Guess
    {
        // Busca o palpite X1 independente (pool_id null)
        return Guess::where('user_id', $userId)
            ->where('fixture_id', $fixtureId)
            ->whereNull('pool_id')
            ->first();
    }

    private function concludeChallenge(Challenge $challenge, ?int $winnerId): void
    {
        $challenge->update([
            'status'       => 'completed',
            'winner_id'    => $winnerId,
            'completed_at' => now(),
        ]);

        $this->updateX1Stats($challenge, $winnerId);
    }

    private function updateX1Stats(Challenge $challenge, ?int $winnerId): void
    {
        $challengerId = $challenge->challenger_id;
        $challengedId = $challenge->challenged_id;

        DB::transaction(function () use ($challengerId, $challengedId, $winnerId) {
            $challenger = User::find($challengerId);
            $challenged = User::find($challengedId);

            if (! $challenger || ! $challenged) return;

            if ($winnerId === null) {
                // Empate
                $challenger->increment('x1_draws');
                $challenged->increment('x1_draws');
                $challenger->forceFill(['x1_streak' => 0])->save();
                $challenged->forceFill(['x1_streak' => 0])->save();
            } elseif ($winnerId === $challengerId) {
                $challenger->increment('x1_wins');
                $challenger->increment('x1_streak');
                $challenged->increment('x1_losses');
                $challenged->forceFill(['x1_streak' => 0])->save();
            } else {
                $challenged->increment('x1_wins');
                $challenged->increment('x1_streak');
                $challenger->increment('x1_losses');
                $challenger->forceFill(['x1_streak' => 0])->save();
            }
        });
    }
}
