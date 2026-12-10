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

        if (! $googleUser->getEmail() || (($googleUser->user['email_verified'] ?? true) === false)) {
            return redirect()->route('login')->withErrors(['email' => 'Sua conta Google não tem e-mail confirmado.']);
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Conta criada com senha e e-mail nunca confirmado pode ser de outra pessoa:
            // o Google prova o dono do e-mail, então a senha antiga é descartada.
            if (! $user->email_verified_at) {
                $user->forceFill([
                    'password'          => Str::random(40),
                    'remember_token'    => Str::random(60),
                    'email_verified_at' => now(),
                ]);
            }

            // Vincula o Google à conta existente
            $user->fill([
                'provider'    => 'google',
                'provider_id' => $googleUser->getId(),
                'avatar_url'  => $googleUser->getAvatar(),
            ])->save();
        } else {
            // Cria novo usuário
            $user = (new User)->forceFill([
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
            $user->save();

            event(new Registered($user));
        }

        Auth::login($user);

        if (! $user->favorite_team_id) {
            return redirect()->route('onboarding');
        }

        return redirect()->intended(route('dashboard'));
    }
}
