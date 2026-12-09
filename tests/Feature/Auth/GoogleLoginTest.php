<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

it('cria conta no primeiro login com Google', function () {
    $google = (new SocialiteUser)->map([
        'id' => 'g-123', 'name' => 'Torcedor Teste', 'email' => 'torcedor@example.test', 'avatar' => null,
    ]);
    Socialite::shouldReceive('driver->user')->andReturn($google);

    $this->get('/auth/google/callback')->assertRedirect(route('onboarding'));

    $user = User::firstWhere('email', 'torcedor@example.test');
    expect($user)->not->toBeNull()
        ->and($user->password)->not->toBeEmpty();
    $this->assertAuthenticatedAs($user);
});
