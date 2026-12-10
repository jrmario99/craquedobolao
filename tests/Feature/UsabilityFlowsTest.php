<?php

use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\Guess;
use App\Models\League;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\User;

function ufPool(User $owner): Pool
{
    $league = League::create(['api_id' => 'BSA', 'name' => 'B', 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026]);
    $pool = Pool::create(['name' => 'Galera', 'owner_id' => $owner->id, 'league_id' => $league->id, 'season' => '2026', 'invite_code' => 'conv1234', 'is_active' => true, 'settings' => (new Pool)->defaultSettings()]);
    PoolMember::create(['pool_id' => $pool->id, 'user_id' => $owner->id, 'joined_at' => now()]);

    return $pool;
}

it('membro sai do bolão (antes dava 403) e o dono não', function () {
    [$owner, $member] = User::factory()->count(2)->create();
    $pool = ufPool($owner);
    PoolMember::create(['pool_id' => $pool->id, 'user_id' => $member->id, 'joined_at' => now()]);

    $this->actingAs($member)->delete("/pools/{$pool->id}/membership")->assertRedirect(route('pools.index'));
    $this->actingAs($owner)->delete("/pools/{$pool->id}/membership")->assertSessionHas('error');

    expect(PoolMember::where('pool_id', $pool->id)->pluck('user_id')->all())->toBe([$owner->id]);
});

it('quem volta ao bolão recupera os pontos dos palpites', function () {
    [$owner, $member] = User::factory()->count(2)->create();
    $pool = ufPool($owner);
    $f = Fixture::create(['api_id' => 1, 'league_id' => $pool->league_id, 'season' => 2026, 'round' => 'R 1', 'date' => now()->subDay(), 'status' => 'FT', 'home_team_name' => 'A', 'away_team_name' => 'B']);
    Guess::create(['user_id' => $member->id, 'fixture_id' => $f->id, 'pool_id' => $pool->id, 'home_guess' => 1, 'away_guess' => 0, 'points_earned' => 7]);

    $this->actingAs($member)->get('/join/conv1234');

    expect(PoolMember::where('pool_id', $pool->id)->where('user_id', $member->id)->value('total_points'))->toBe(7);
});

it('convite de bolão sobrevive ao cadastro + onboarding', function () {
    ufPool(User::factory()->create());

    $this->get('/join/conv1234')->assertRedirect(route('login'));
    $this->post('/register', ['name' => 'Novo', 'email' => 'novo@example.test', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertRedirect(route('onboarding'));

    $this->post('/onboarding/skip')->assertRedirect('/join/conv1234');
});

it('convite de X1 aberto por visitante volta para o desafio depois do login', function () {
    $a = User::factory()->create();
    $league = League::create(['api_id' => 'BSA', 'name' => 'B', 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026]);
    $f = Fixture::create(['api_id' => 2, 'league_id' => $league->id, 'season' => 2026, 'round' => 'R 1', 'date' => now()->addDay(), 'status' => 'NS', 'home_team_name' => 'A', 'away_team_name' => 'B']);
    $c = Challenge::create(['challenger_id' => $a->id, 'challenged_id' => $a->id, 'fixture_id' => $f->id, 'status' => 'pending', 'condition_type' => 'livre']);
    $b = User::factory()->create();

    $this->get("/x1/{$c->invite_token}")->assertOk();
    $this->post('/login', ['email' => $b->email, 'password' => 'password'])->assertRedirect("/x1/{$c->invite_token}");
});

it('copiar palpite para outro bolão sem is_joker mantém o Coringa de lá', function () {
    $u = User::factory()->create();
    $pool = ufPool($u);
    $f = Fixture::create(['api_id' => 3, 'league_id' => $pool->league_id, 'season' => 2026, 'round' => 'R 1', 'date' => now()->addDay(), 'status' => 'NS', 'home_team_name' => 'A', 'away_team_name' => 'B']);
    Guess::create(['user_id' => $u->id, 'fixture_id' => $f->id, 'pool_id' => $pool->id, 'home_guess' => 1, 'away_guess' => 0, 'is_joker' => true]);

    $this->actingAs($u)->postJson('/guesses', ['fixture_id' => $f->id, 'home_guess' => 2, 'away_guess' => 0, 'pool_id' => $pool->id])->assertOk();

    expect(Guess::first())->home_guess->toBe(2)->is_joker->toBeTrue();
});

it('mensagens do servidor chegam ao front (flash)', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->withSession(['error' => 'Limite atingido'])->get('/profile')
        ->assertInertia(fn ($p) => $p->where('flash.error', 'Limite atingido'));
});
