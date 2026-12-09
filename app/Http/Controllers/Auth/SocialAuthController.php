<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Vincula o Google à conta existente
            $user->update([
                'provider'    => 'google',
                'provider_id' => $googleUser->getId(),
                'avatar_url'  => $googleUser->getAvatar(),
            ]);
        } else {
            // Cria novo usuário
            $user = User::create([
                'name'              => $googleUser->getName(),
                'email'             => $googleUser->getEmail(),
                'handle'            => User::generateHandle($googleUser->getName()),
                'provider'          => 'google',
                'provider_id'       => $googleUser->getId(),
                'avatar_url'        => $googleUser->getAvatar(),
                'email_verified_at' => now(),
                // users.password é NOT NULL; senha aleatória até o usuário definir uma ("Esqueci a senha").
                'password'          => Str::random(40), // cast 'hashed' do model aplica o hash
            ]);

            event(new Registered($user));
        }

        Auth::login($user);

        if (! $user->favorite_team_id) {
            return redirect()->route('onboarding');
        }

        return redirect()->route('dashboard');
    }
}
