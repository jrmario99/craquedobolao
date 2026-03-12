<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Guess;
use App\Models\Pool;

class PointsCalculatorService
{
    public function calculate(Guess $guess, Fixture $fixture, ?Pool $pool = null): array
    {
        if ($fixture->status === 'CANC') {
            return $this->buildResult(0, 0, null, 1.0, 0);
        }

        $scoring = $this->getScoringConfig($pool);
        $gameMode = $pool?->settings['game_mode'] ?? 'classic';
        $roundWeightEnabled = $pool?->settings['round_weight_enabled'] ?? false;
        $roundWeightStart = $pool?->settings['round_weight_start'] ?? 30;
        $roundWeightMultiplier = $pool?->settings['round_weight_multiplier'] ?? 1.5;

        // 1. Cálculo base
        $base = $this->calculateBase(
            $guess->home_guess, $guess->away_guess,
            $fixture->home_score, $fixture->away_score,
            $scoring
        );

        // 2. Multiplicador Coringa
        $jokerMultiplier = ($guess->is_joker && $base > 0) ? 2 : 1;
        $afterJoker = $base * $jokerMultiplier;

        // 3. Bônus modo de jogo (só aplica se houve acerto)
        $gameModeBonus = 0;
        if ($base > 0) {
            $gameModeBonus = $this->calculateGameModeBonus($gameMode, $fixture->home_score, $fixture->away_score);
        }
        $afterGameMode = $afterJoker + $gameModeBonus;

        // 4. Peso de rodada
        $roundWeight = 1.0;
        if ($roundWeightEnabled) {
            $roundNumber = $this->extractRoundNumber($fixture->round);
            if ($roundNumber >= $roundWeightStart) {
                $roundWeight = $roundWeightMultiplier;
            }
        }

        $total = (int) round($afterGameMode * $roundWeight);

        return $this->buildResult($base, $jokerMultiplier, $gameModeBonus, $roundWeight, $total);
    }

    private function calculateBase(
        int $homeGuess, int $awayGuess,
        int $homeScore, int $awayScore,
        array $scoring
    ): int {
        // Placar exato
        if ($homeGuess === $homeScore && $awayGuess === $awayScore) {
            return $scoring['exact_score'];
        }

        $guessWinner = $this->getWinner($homeGuess, $awayGuess);
        $actualWinner = $this->getWinner($homeScore, $awayScore);

        // Empate não exato
        if ($guessWinner === 'draw' && $actualWinner === 'draw') {
            return $scoring['draw_not_exact'];
        }

        // Vencedor correto
        if ($guessWinner === $actualWinner && $guessWinner !== 'draw') {
            $guessDiff = abs($homeGuess - $awayGuess);
            $actualDiff = abs($homeScore - $awayScore);

            // Vencedor + saldo de gols igual
            if ($guessDiff === $actualDiff) {
                return $scoring['winner_plus_diff'];
            }

            // Vencedor seco
            return $scoring['winner_only'];
        }

        return $scoring['wrong'];
    }

    private function calculateGameModeBonus(string $gameMode, int $homeScore, int $awayScore): int
    {
        $totalGoals = $homeScore + $awayScore;

        return match ($gameMode) {
            'shooter' => $totalGoals > 3 ? 2 : 0,
            'retranqueiro' => ($totalGoals < 2 || $awayScore === 0) ? 2 : 0,
            default => 0,
        };
    }

    private function getWinner(int $home, int $away): string
    {
        if ($home > $away) return 'home';
        if ($away > $home) return 'away';
        return 'draw';
    }

    private function getScoringConfig(?Pool $pool): array
    {
        $defaults = [
            'exact_score' => 10,
            'winner_plus_diff' => 7,
            'winner_only' => 5,
            'draw_not_exact' => 4,
            'wrong' => 0,
        ];

        if ($pool === null) {
            return $defaults;
        }

        return array_merge($defaults, $pool->settings['scoring'] ?? []);
    }

    private function extractRoundNumber(string $round): int
    {
        preg_match('/(\d+)/', $round, $matches);
        return (int) ($matches[1] ?? 0);
    }

    private function buildResult(int $base, int $jokerMultiplier, ?int $gameModeBonus, float $roundWeight, int $total): array
    {
        return [
            'base' => $base,
            'joker_multiplier' => $jokerMultiplier,
            'game_mode_bonus' => $gameModeBonus,
            'round_weight' => $roundWeight,
            'total' => $total,
        ];
    }
}
