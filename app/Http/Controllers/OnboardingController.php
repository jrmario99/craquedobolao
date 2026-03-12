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

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'team_id'   => 'required|integer',
            'team_name' => 'required|string|max:255',
            'team_logo' => 'nullable|string|max:500',
        ]);

        $team = Team::firstOrCreate(
            ['api_id' => $request->team_id],
            [
                'name'     => $request->team_name,
                'logo_url' => $request->team_logo,
            ]
        );

        $request->user()->update(['favorite_team_id' => $team->id]);

        return redirect()->route('dashboard');
    }

    public function skip(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }
}
