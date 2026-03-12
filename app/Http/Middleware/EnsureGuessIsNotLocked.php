<?php

namespace App\Http\Middleware;

use App\Models\Fixture;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGuessIsNotLocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $fixtureId = $request->input('fixture_id');

        if ($fixtureId) {
            $fixture = Fixture::find($fixtureId);

            if ($fixture && $fixture->isLocked()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Palpite bloqueado. Esta partida já foi iniciada ou começa em menos de 5 minutos.',
                    ], 422);
                }

                return back()->with('error', 'Palpite bloqueado para esta partida.');
            }
        }

        return $next($request);
    }
}
