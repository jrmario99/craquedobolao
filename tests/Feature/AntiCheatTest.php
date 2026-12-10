<?php

use App\Jobs\CalculatePointsJob;
use App\Jobs\LiquidateChallengesJob;
use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\Guess;
use App\Models\League;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\User;
use App\Services\PointsCalculatorService;
use Illuminate\Support\Facades\Queue;

function acLeague(string $code = 'BSA'): League
{
    return League::create([
        'api_id' => $code, 'name' => $code, 'country' => 'X', 'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026,
    ]);
}

function acFixture(League $league, array $attrs = []): Fixture
{
    static $apiId = 100;

    return Fixture::create(array_merge([
        'api_id' => ++$apiId, 'league_id' => $league->id, 'season' => 2026, 'round' => 'Regular Season - 7',
        'date' => now()->addDay(), 'status' => 'NS', 'home_team_name' => 'Casa', 'away_team_name' => 'Fora',
    ], $attrs));
}

function acPool(League $league, User $owner, array $settings = []): Pool
{
    $pool = Pool::create([
        'name' => 'Bolão', 'owner_id' => $owner->id, 'league_id' => $league->id, 'season' => '2026',
        'invite_code' => Str::random(8), 'is_active' => true,
        'settings' => array_merge((new Pool)->defaultSettings(), $settings),
    ]);
    PoolMember::create(['pool_id' => $pool->id, 'user_id' => $owner->id, 'joined_at' => now()]);

    return $pool;
}

function acChallenge(User $a, User $b, Fixture $f, string $status = 'accepted'): Challenge
{
    return Challenge::create([
        'challenger_id' => $a->id, 'challenged_id' => $b->id, 'fixture_id' => $f->id,
        'status' => $status, 'condition_type' => 'livre',
    ]);
}

// ── X1 ──────────────────────────────────────────────────────────────────────

it('não cria X1 em jogo que já travou, mesmo com status NS atrasado', function () {
    $f = acFixture(acLeague(), ['date' => now()->addMinutes(3)]);

    $this->actingAs(User::factory()->create())
        ->post('/desafios', ['fixture_id' => $f->id, 'home_guess' => 1, 'away_guess' => 0])
        ->assertSessionHasErrors('fixture_id');

    expect(Challenge::count())->toBe(0);
});

it('não aceita X1 em jogo que já travou', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $c = acChallenge($a, $a, acFixture(acLeague(), ['date' => now()->addMinutes(3)]), 'pending');

    $this->actingAs($b)->post("/desafios/{$c->id}/accept", ['home_guess' => 0, 'away_guess' => 0])
        ->assertSessionHasErrors('accept');

    expect($c->fresh()->status)->toBe('pending');
});

it('esconde os palpites do X1 até o jogo travar', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $f = acFixture(acLeague());
    $c = acChallenge($a, $b, $f);
    Guess::create(['user_id' => $a->id, 'fixture_id' => $f->id, 'home_guess' => 2, 'away_guess' => 1]);

    $this->actingAs($b)->get("/x1/{$c->invite_token}")
        ->assertInertia(fn ($p) => $p->where('challengerGuess', null));

    $f->update(['date' => now()->addMinutes(2)]);

    $this->actingAs($b)->get("/x1/{$c->invite_token}")
        ->assertInertia(fn ($p) => $p->where('challengerGuess.home_guess', 2));
});

it('não deixa estranho recusar convite aberto', function () {
    [$a, $stranger] = User::factory()->count(2)->create();
    $c = acChallenge($a, $a, acFixture(acLeague()), 'pending');

    $this->actingAs($stranger)->post("/desafios/{$c->id}/decline")->assertForbidden();
    expect($c->fresh()->status)->toBe('pending');
});

it('não deixa desafiar a si mesmo', function () {
    $a = User::factory()->create();

    $this->actingAs($a)->post('/desafios', [
        'fixture_id' => acFixture(acLeague())->id, 'home_guess' => 1, 'away_guess' => 0, 'challenged_id' => $a->id,
    ])->assertSessionHasErrors('challenged_id');
});

// ── Palpites e Coringa ─────────────────────────────────────────────────────

it('não aceita palpite em bolão do qual o usuário não é membro', function () {
    $league = acLeague();
    $pool = acPool($league, User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->postJson('/guesses', ['fixture_id' => acFixture($league)->id, 'home_guess' => 1, 'away_guess' => 0, 'pool_id' => $pool->id])
        ->assertForbidden();
});

it('Coringa de uma liga não apaga o Coringa de outra com o mesmo nome de rodada', function () {
    $u = User::factory()->create();
    $other = acFixture(acLeague('PL'));
    Guess::create(['user_id' => $u->id, 'fixture_id' => $other->id, 'home_guess' => 1, 'away_guess' => 0, 'is_joker' => true]);

    $this->actingAs($u)
        ->postJson('/guesses', ['fixture_id' => acFixture(acLeague())->id, 'home_guess' => 2, 'away_guess' => 0, 'is_joker' => true])
        ->assertOk()->assertJson(['cleared_fixture_id' => null]);

    expect(Guess::firstWhere('fixture_id', $other->id)->is_joker)->toBeTrue();
});

it('não tira o Coringa de jogo já travado pelo toggle', function () {
    $u = User::factory()->create();
    $league = acLeague();
    $locked = acFixture($league, ['date' => now()->addMinutes(2)]);
    Guess::create(['user_id' => $u->id, 'fixture_id' => $locked->id, 'home_guess' => 1, 'away_guess' => 0, 'is_joker' => true]);
    $g = Guess::create(['user_id' => $u->id, 'fixture_id' => acFixture($league)->id, 'home_guess' => 1, 'away_guess' => 0]);

    $this->actingAs($u)->patchJson("/guesses/{$g->id}/joker")->assertStatus(422);

    expect(Guess::firstWhere('fixture_id', $locked->id)->is_joker)->toBeTrue();
});

it('recusa Coringa em bolão com Coringa desligado', function () {
    $u = User::factory()->create();
    $league = acLeague();
    $pool = acPool($league, $u, ['joker_enabled' => false]);

    $this->actingAs($u)
        ->postJson('/guesses', ['fixture_id' => acFixture($league)->id, 'home_guess' => 1, 'away_guess' => 0, 'pool_id' => $pool->id, 'is_joker' => true])
        ->assertStatus(422);
});

it('impede dois palpites X1 do mesmo usuário no mesmo jogo', function () {
    $u = User::factory()->create();
    $f = acFixture(acLeague());
    Guess::create(['user_id' => $u->id, 'fixture_id' => $f->id, 'home_guess' => 1, 'away_guess' => 0]);

    expect(fn () => Guess::create(['user_id' => $u->id, 'fixture_id' => $f->id, 'home_guess' => 2, 'away_guess' => 0]))
        ->toThrow(\Illuminate\Database\UniqueConstraintViolationException::class);
});

// ── Pontuação e liquidação ─────────────────────────────────────────────────

it('não soma pontos em dobro ao reprocessar o jogo', function () {
    Queue::fake();
    $u = User::factory()->create();
    $league = acLeague();
    $pool = acPool($league, $u);
    $f = acFixture($league, ['status' => 'FT', 'home_score' => 2, 'away_score' => 1, 'date' => now()->subHours(3)]);
    Guess::create(['user_id' => $u->id, 'fixture_id' => $f->id, 'pool_id' => $pool->id, 'home_guess' => 2, 'away_guess' => 1]);

    $run = fn () => (new CalculatePointsJob($f->id))->handle(app(PointsCalculatorService::class));
    $run();
    $run(); // retry: já processado
    $f->update(['points_processed' => false]); // reprocessamento --force
    $run();

    expect(PoolMember::where('pool_id', $pool->id)->where('user_id', $u->id)->value('total_points'))->toBe(10);
});

it('cancela convite pendente no fim do jogo, sem mexer no histórico X1', function () {
    $a = User::factory()->create();
    $f = acFixture(acLeague(), ['status' => 'FT', 'home_score' => 1, 'away_score' => 0, 'date' => now()->subHours(3)]);
    $c = acChallenge($a, $a, $f, 'pending');

    app()->call([new LiquidateChallengesJob($f->id), 'handle']);

    expect($c->fresh()->status)->toBe('cancelled')
        ->and($a->fresh()->x1_draws)->toBe(0);
});

it('liquida o X1 uma vez só', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $f = acFixture(acLeague(), ['status' => 'FT', 'home_score' => 1, 'away_score' => 0, 'date' => now()->subHours(3)]);
    acChallenge($a, $b, $f);
    Guess::create(['user_id' => $a->id, 'fixture_id' => $f->id, 'home_guess' => 1, 'away_guess' => 0]);
    Guess::create(['user_id' => $b->id, 'fixture_id' => $f->id, 'home_guess' => 0, 'away_guess' => 2]);

    app()->call([new LiquidateChallengesJob($f->id), 'handle']);
    app()->call([new LiquidateChallengesJob($f->id), 'handle']);

    expect($a->fresh()->x1_wins)->toBe(1)->and($b->fresh()->x1_losses)->toBe(1);
});
