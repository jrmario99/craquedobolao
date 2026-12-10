<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Challenge;
use App\Models\Team;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /** Serviços de Web Push dos navegadores (Chrome/Edge, Firefox, Safari). */
    private const PUSH_HOSTS = [
        'fcm.googleapis.com', '*.notify.windows.com', 'updates.push.services.mozilla.com', '*.push.apple.com',
    ];

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $totalPoints = $user->pools()->sum('pool_members.total_points');
        $guessCount  = $user->guesses()->count();
        $bestRank    = $user->pools()->min('pool_members.current_rank');

        // ── H2H: histórico por adversário ───────────────────────────────────
        $h2h = Challenge::where('status', 'completed')
            ->where(fn ($q) => $q->where('challenger_id', $user->id)
                                  ->orWhere('challenged_id', $user->id))
            // exclui desafios abertos sem adversário real
            ->where('challenger_id', '!=', \DB::raw('challenged_id'))
            ->with([
                'challenger:id,name',
                'challenged:id,name',
                'fixture:id,home_team_name,away_team_name',
            ])
            ->orderByDesc('completed_at')
            ->get()
            ->groupBy(function ($c) use ($user) {
                // chave = ID do adversário
                return $c->challenger_id === $user->id
                    ? $c->challenged_id
                    : $c->challenger_id;
            })
            ->map(function ($duels, $opponentId) use ($user) {
                $first    = $duels->first();
                $opponent = $first->challenger_id === $user->id
                    ? $first->challenged
                    : $first->challenger;

                $wins   = $duels->filter(fn ($c) => $c->winner_id === $user->id)->count();
                $losses = $duels->filter(fn ($c) => $c->winner_id !== null && $c->winner_id !== $user->id)->count();
                $draws  = $duels->filter(fn ($c) => $c->winner_id === null)->count();

                return [
                    'opponent_id'   => $opponentId,
                    'opponent_name' => $opponent?->name ?? 'Desconhecido',
                    'total'         => $duels->count(),
                    'wins'          => $wins,
                    'losses'        => $losses,
                    'draws'         => $draws,
                    'last_duels'    => $duels->take(5)->map(fn ($c) => [
                        'fixture_label' => $c->fixture
                            ? "{$c->fixture->home_team_name} x {$c->fixture->away_team_name}"
                            : null,
                        'result'        => $c->winner_id === $user->id
                            ? 'win'
                            : ($c->winner_id === null ? 'draw' : 'loss'),
                        'completed_at'  => $c->completed_at?->format('d/m/Y'),
                    ])->values(),
                ];
            })
            ->sortByDesc('total')
            ->values();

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
            'h2h' => $h2h,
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
        $data = $request->validate([
            'subscription'             => 'nullable|array',
            'subscription.endpoint'    => ['required_with:subscription', 'string', 'max:1000', 'url:https', function ($attribute, $value, $fail) {
                $host = parse_url($value, PHP_URL_HOST) ?: '';
                if (! Str::is(self::PUSH_HOSTS, $host)) {
                    $fail('Endpoint de push não reconhecido.');
                }
            }],
            'subscription.keys.p256dh' => 'required_with:subscription|string|max:255',
            'subscription.keys.auth'   => 'required_with:subscription|string|max:255',
        ]);

        $sub = $data['subscription'] ?? null;

        $request->user()->update([
            'push_subscription' => $sub ? [
                'endpoint' => $sub['endpoint'],
                'keys'     => ['p256dh' => $sub['keys']['p256dh'], 'auth' => $sub['keys']['auth']],
            ] : null,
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

        // Excluir a conta apaga os bolões do usuário (FK em cascata): não pode levar junto o bolão dos amigos.
        $hasSharedPool = $user->ownedPools()->where('is_active', true)
            ->whereHas('poolMembers', fn ($q) => $q->where('user_id', '!=', $user->id))
            ->exists();

        if ($hasSharedPool) {
            return back()->withErrors(['password' => 'Você é dono de um bolão com outros participantes. Encerre o bolão antes de excluir a conta.']);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
