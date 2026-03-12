<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Guess;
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

        // Coringa: troca automática — remove o anterior da mesma rodada (se houver)
        $clearedFixtureId = null;
        if ($validated['is_joker'] ?? false) {
            $previous = Guess::where('user_id', $request->user()->id)
                ->where('pool_id', $validated['pool_id'] ?? null)
                ->where('is_joker', true)
                ->whereHas('fixture', function ($q) use ($fixture) {
                    $q->where('round', $fixture->round)
                      ->where('id', '!=', $fixture->id);
                })
                ->first();

            if ($previous) {
                $clearedFixtureId = $previous->fixture_id;
                $previous->update(['is_joker' => false]);
            }
        }

        $guess = Guess::updateOrCreate(
            [
                'user_id'    => $request->user()->id,
                'fixture_id' => $validated['fixture_id'],
                'pool_id'    => $validated['pool_id'] ?? null,
            ],
            [
                'home_guess' => $validated['home_guess'],
                'away_guess' => $validated['away_guess'],
                'is_joker'   => $validated['is_joker'] ?? false,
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
            $previous = Guess::where('user_id', $request->user()->id)
                ->where('pool_id', $guess->pool_id)
                ->where('is_joker', true)
                ->whereHas('fixture', function ($q) use ($fixture) {
                    $q->where('round', $fixture->round)
                      ->where('id', '!=', $fixture->id);
                })
                ->first();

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
}
