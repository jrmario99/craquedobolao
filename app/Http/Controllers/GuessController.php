<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Guess;
use App\Models\Pool;
use App\Models\PoolMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuessController extends Controller
{
    /**
     * Cria ou atualiza um palpite.
     * Usado pelo autosave do MatchCard via Inertia router.post.
     */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fixture_id' => 'required|integer|exists:fixtures,id',
            'home_guess'  => 'required|integer|min:0|max:99',
            'away_guess'  => 'required|integer|min:0|max:99',
            'is_joker'    => 'boolean',
            'pool_id'     => 'nullable|integer|exists:pools,id',
        ]);

        $fixture = Fixture::findOrFail($validated['fixture_id']);

        if ($fixture->isLocked()) {
            return response()->json([
                'message' => 'Palpite bloqueado. A partida começa em menos de 5 minutos.',
            ], 422);
        }

        $poolId = $validated['pool_id'] ?? null;

        // Palpite de bolão: só membro, e só jogos da liga do bolão
        if ($poolId) {
            $pool = Pool::find($poolId);
            $isMember = PoolMember::where('pool_id', $poolId)->where('user_id', $request->user()->id)->exists();

            if (! $isMember || ! $pool->is_active || $pool->league_id !== $fixture->league_id) {
                return response()->json(['message' => 'Você não pode palpitar neste bolão.'], 403);
            }
        }

        // Coringa: troca automática — remove o anterior da mesma rodada (se houver)
        $clearedFixtureId = null;
        if ($validated['is_joker'] ?? false) {
            if (! $this->jokerAllowed($poolId)) {
                return response()->json(['message' => 'Este bolão não usa Coringa.'], 422);
            }

            $previous = $this->previousJoker($request->user()->id, $poolId, $fixture);

            if ($previous) {
                // Não permite trocar se o jogo com o Coringa atual já está bloqueado
                if ($previous->fixture->isLocked()) {
                    return response()->json([
                        'message' => 'O Coringa está em um jogo já bloqueado e não pode ser trocado.',
                    ], 422);
                }

                $clearedFixtureId = $previous->fixture_id;
                $previous->update(['is_joker' => false]);
            }
        }

        $guess = Guess::updateOrCreate(
            [
                'user_id'    => $request->user()->id,
                'fixture_id' => $validated['fixture_id'],
                'pool_id'    => $poolId,
            ],
            [
                'home_guess' => $validated['home_guess'],
                'away_guess' => $validated['away_guess'],
                // is_joker ausente (cópia para outros bolões) mantém o Coringa que já existe
                ...($request->has('is_joker') ? ['is_joker' => $validated['is_joker']] : []),
            ]
        );

        return response()->json([
            'guess' => [
                'id'              => $guess->id,
                'home_guess'      => $guess->home_guess,
                'away_guess'      => $guess->away_guess,
                'is_joker'        => $guess->is_joker,
            ],
            'cleared_fixture_id' => $clearedFixtureId,
        ]);
    }

    /**
     * Alterna o Coringa em um palpite existente.
     */
    public function toggleJoker(Request $request, Guess $guess): JsonResponse
    {
        if ($guess->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Não autorizado.'], 403);
        }

        $fixture = $guess->fixture;

        if ($fixture->isLocked()) {
            return response()->json([
                'message' => 'Não é possível alterar o Coringa. A partida já está bloqueada.',
            ], 422);
        }

        // Ao ativar: troca automática — remove o Coringa anterior da mesma rodada
        $clearedFixtureId = null;
        if (! $guess->is_joker) {
            if (! $this->jokerAllowed($guess->pool_id)) {
                return response()->json(['message' => 'Este bolão não usa Coringa.'], 422);
            }

            $previous = $this->previousJoker($request->user()->id, $guess->pool_id, $fixture);

            if ($previous?->fixture->isLocked()) {
                return response()->json([
                    'message' => 'O Coringa está em um jogo já bloqueado e não pode ser trocado.',
                ], 422);
            }

            if ($previous) {
                $clearedFixtureId = $previous->fixture_id;
                $previous->update(['is_joker' => false]);
            }
        }

        $guess->update(['is_joker' => ! $guess->is_joker]);

        return response()->json([
            'is_joker'           => $guess->is_joker,
            'cleared_fixture_id' => $clearedFixtureId,
        ]);
    }

    /** Coringa já usado na mesma rodada da mesma liga/temporada (nomes de rodada se repetem entre ligas). */
    private function previousJoker(int $userId, ?int $poolId, Fixture $fixture): ?Guess
    {
        return Guess::where('user_id', $userId)
            ->where('pool_id', $poolId)
            ->where('is_joker', true)
            ->whereHas('fixture', fn ($q) => $q
                ->where('league_id', $fixture->league_id)
                ->where('season', $fixture->season)
                ->where('round', $fixture->round)
                ->where('id', '!=', $fixture->id))
            ->with('fixture')
            ->first();
    }

    private function jokerAllowed(?int $poolId): bool
    {
        return ! $poolId || (Pool::find($poolId)?->settings['joker_enabled'] ?? true);
    }
}
