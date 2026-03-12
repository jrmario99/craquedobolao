<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Team;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $totalPoints = $user->pools()->sum('pool_members.total_points');
        $guessCount  = $user->guesses()->count();
        $bestRank    = $user->pools()->min('pool_members.current_rank');

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail'     => $user instanceof MustVerifyEmail,
            'status'              => session('status'),
            'teams'               => Team::orderBy('name')->get(['id', 'name', 'logo_url']),
            'favoriteTeamId'      => $user->favorite_team_id,
            'hasPushSubscription' => ! empty($user->push_subscription),
            'vapidPublicKey'      => config('services.vapid.public_key'),
            'stats' => [
                'total_points' => (int) $totalPoints,
                'guess_count'  => $guessCount,
                'best_rank'    => $bestRank,
                'x1_wins'      => $user->x1_wins   ?? 0,
                'x1_losses'    => $user->x1_losses  ?? 0,
                'x1_draws'     => $user->x1_draws   ?? 0,
                'x1_streak'    => $user->x1_streak  ?? 0,
            ],
            'plan' => [
                'is_vip'         => $user->isActiveVip(),
                'vip_expires_at' => $user->vip_expires_at?->format('d/m/Y'),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Salva ou remove a push subscription do usuário.
     */
    public function updatePushSubscription(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'subscription' => 'nullable|array',
        ]);

        $request->user()->update([
            'push_subscription' => $request->subscription,
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
