<?php

use App\Events\RankingUpdated;
use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\League;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

it('login Google descarta a senha de conta com e-mail nunca confirmado', function () {
    $squatter = User::factory()->unverified()->create(['email' => 'vitima@example.test', 'password' => 'senha-do-invasor']);
    Socialite::shouldReceive('driver->user')->andReturn(
        (new SocialiteUser)->map(['id' => 'g-1', 'name' => 'Vítima', 'email' => 'vitima@example.test', 'avatar' => null])
    );

    $this->get('/auth/google/callback')->assertRedirect();

    $user = $squatter->fresh();
    expect(Hash::check('senha-do-invasor', $user->password))->toBeFalse()
        ->and($user->email_verified_at)->not->toBeNull();
});

it('não aceita is_vip nem placar X1 por atribuição em massa', function () {
    $u = User::factory()->create();
    $u->update(['is_vip' => true, 'x1_wins' => 99]);

    expect($u->fresh()->is_vip)->toBeFalse()->and($u->fresh()->x1_wins)->toBe(0);
});

it('não manda dados internos do usuário para o front', function () {
    $u = User::factory()->create();
    $u->forceFill(['push_subscription' => ['endpoint' => 'https://fcm.googleapis.com/x']])->save();

    $this->actingAs($u)->get('/profile')
        ->assertInertia(fn ($p) => $p->where('auth.user.id', $u->id)->missing('auth.user.push_subscription'));
});

it('recusa endpoint de push fora dos serviços conhecidos (SSRF)', function () {
    $u = User::factory()->create();
    $keys = ['p256dh' => 'k', 'auth' => 'a'];

    $this->actingAs($u)->postJson('/profile/push-subscription', ['subscription' => ['endpoint' => 'https://169.254.169.254/latest', 'keys' => $keys]])
        ->assertStatus(422);
    $this->actingAs($u)->postJson('/profile/push-subscription', ['subscription' => ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => $keys]])
        ->assertOk();

    expect(json_decode($u->fresh()->push_subscription, true)['endpoint'])->toBe('https://fcm.googleapis.com/fcm/send/abc');
});

it('onboarding só aceita time que existe na API, com nome da API', function () {
    Http::fake(['*/competitions/BSA/teams' => Http::response(['teams' => [['id' => 1776, 'shortName' => 'São Paulo', 'crest' => null]]])]);
    $u = User::factory()->create();

    $this->actingAs($u)->post('/onboarding', ['team_id' => 999, 'team_name' => 'Hackers FC'])->assertSessionHasErrors('team_id');
    $this->actingAs($u)->post('/onboarding', ['team_id' => 1776, 'team_name' => 'Hackers FC'])->assertRedirect(route('dashboard'));

    expect(Team::firstWhere('api_id', 1776)->name)->toBe('São Paulo')
        ->and(Team::where('name', 'Hackers FC')->exists())->toBeFalse();
});

it('recusa pontuação inválida ao criar bolão', function () {
    $league = League::create(['api_id' => 'BSA', 'name' => 'B', 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026]);

    $this->actingAs(User::factory()->create())->post('/pools', [
        'name' => 'B', 'league_id' => $league->id, 'season' => '2026', 'game_mode' => 'classic',
        'scoring' => ['exact_score' => -50, 'hack' => 1],
    ])->assertSessionHasErrors(['scoring', 'scoring.exact_score']);
});

it('exclui a conta de quem tem desafios (antes dava erro 500)', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $league = League::create(['api_id' => 'BSA', 'name' => 'B', 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026]);
    $f = Fixture::create(['api_id' => 1, 'league_id' => $league->id, 'season' => 2026, 'round' => 'R 1', 'date' => now(), 'status' => 'NS', 'home_team_name' => 'A', 'away_team_name' => 'B']);
    Challenge::create(['challenger_id' => $a->id, 'challenged_id' => $b->id, 'fixture_id' => $f->id, 'status' => 'accepted', 'condition_type' => 'livre']);

    $this->actingAs($a)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

    expect(User::find($a->id))->toBeNull()->and(Challenge::count())->toBe(0);
});

it('não exclui a conta de quem é dono de bolão com amigos', function () {
    [$owner, $friend] = User::factory()->count(2)->create();
    $league = League::create(['api_id' => 'BSA', 'name' => 'B', 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026]);
    $pool = Pool::create(['name' => 'B', 'owner_id' => $owner->id, 'league_id' => $league->id, 'season' => '2026', 'invite_code' => 'abc12345', 'is_active' => true, 'settings' => []]);
    PoolMember::create(['pool_id' => $pool->id, 'user_id' => $owner->id, 'joined_at' => now()]);
    PoolMember::create(['pool_id' => $pool->id, 'user_id' => $friend->id, 'joined_at' => now()]);

    $this->actingAs($owner)->from('/profile')->delete('/profile', ['password' => 'password'])->assertSessionHasErrors('password');

    expect(User::find($owner->id))->not->toBeNull();
});

it('ranking do bolão vai por canal privado', function () {
    expect((new RankingUpdated(1, []))->broadcastOn()[0])->toBeInstanceOf(PrivateChannel::class);
});
