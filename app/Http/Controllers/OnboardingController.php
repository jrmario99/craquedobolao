<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Services\FootballDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(FootballDataService $footballData): Response
    {
        $teams = $footballData->getTeams('BSA');

        return Inertia::render('Onboarding', ['teams' => $teams]);
    }

    public function update(Request $request, FootballDataService $footballData): RedirectResponse
    {
        $request->validate(['team_id' => 'required|integer']);

        // Time já conhecido é usado direto; time novo precisa existir na API (nome/escudo vêm de lá,
        // não do formulário, senão qualquer um cria "times" com nome e imagem arbitrários).
        $team = Team::firstWhere('api_id', $request->team_id);

        if (! $team) {
            $apiTeam = collect($footballData->getTeams('BSA'))->firstWhere('id', (int) $request->team_id);

            if (! $apiTeam) {
                return back()->withErrors(['team_id' => 'Time não encontrado. Tente novamente.']);
            }

            $team = Team::create([
                'api_id'   => $apiTeam['id'],
                'name'     => $apiTeam['name'],
                'logo_url' => $apiTeam['logo'],
            ]);
        }

        $request->user()->update(['favorite_team_id' => $team->id]);

        // Quem chegou por convite (/join, /x1) volta para ele
        return redirect()->intended(route('dashboard'));
    }

    public function skip(): RedirectResponse
    {
        return redirect()->intended(route('dashboard'));
    }
}
