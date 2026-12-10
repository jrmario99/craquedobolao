<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Mensagens de ->with('success'|'error'|'info') — o AppLayout mostra como toast.
            'flash' => fn () => array_filter([
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
                'info'    => $request->session()->get('info'),
            ]),
            'auth' => [
                // Nunca o model inteiro: ele leva push_subscription, stripe_id, provider_id etc. para o HTML.
                'user' => $request->user()?->only([
                    'id', 'name', 'email', 'handle', 'avatar_url', 'email_verified_at', 'favorite_team_id', 'is_vip',
                ]),
            ],
        ];
    }
}
