<?php

use App\Models\Fixture;
use App\Models\Guess;
use App\Models\Pool;
use App\Services\PointsCalculatorService;

beforeEach(function () {
    $this->calculator = new PointsCalculatorService();
});

function makeFixture(int $home, int $away, string $status = 'FT', string $round = 'Regular Season - 1'): Fixture
{
    $fixture = new Fixture();
    $fixture->home_score = $home;
    $fixture->away_score = $away;
    $fixture->status = $status;
    $fixture->round = $round;
    return $fixture;
}

function makeGuess(int $home, int $away, bool $isJoker = false): Guess
{
    $guess = new Guess();
    $guess->home_guess = $home;
    $guess->away_guess = $away;
    $guess->is_joker = $isJoker;
    return $guess;
}

// ─── Cenários de pontuação base ─────────────────────────────────────────────

test('placar exato retorna 10 pontos', function () {
    $result = $this->calculator->calculate(makeGuess(2, 1), makeFixture(2, 1));

    expect($result['base'])->toBe(10)
        ->and($result['total'])->toBe(10);
});

test('vencedor correto com mesmo saldo de gols retorna 7 pontos', function () {
    // Casa vence por 1 gol em ambos (2-1 real, 3-2 palpite)
    $result = $this->calculator->calculate(makeGuess(3, 2), makeFixture(2, 1));

    expect($result['base'])->toBe(7)
        ->and($result['total'])->toBe(7);
});

test('vencedor correto sem mesmo saldo retorna 5 pontos', function () {
    $result = $this->calculator->calculate(makeGuess(3, 0), makeFixture(2, 1));

    expect($result['base'])->toBe(5)
        ->and($result['total'])->toBe(5);
});

test('empate nao exato retorna 4 pontos', function () {
    $result = $this->calculator->calculate(makeGuess(1, 1), makeFixture(2, 2));

    expect($result['base'])->toBe(4)
        ->and($result['total'])->toBe(4);
});

test('palpite errado retorna 0 pontos', function () {
    $result = $this->calculator->calculate(makeGuess(2, 0), makeFixture(0, 1));

    expect($result['base'])->toBe(0)
        ->and($result['total'])->toBe(0);
});

// ─── Coringa ─────────────────────────────────────────────────────────────────

test('coringa dobra pontos quando ha acerto', function () {
    $result = $this->calculator->calculate(makeGuess(2, 1, isJoker: true), makeFixture(2, 1));

    expect($result['joker_multiplier'])->toBe(2)
        ->and($result['total'])->toBe(20);
});

test('coringa nao multiplica pontos quando erra', function () {
    $result = $this->calculator->calculate(makeGuess(2, 0, isJoker: true), makeFixture(0, 1));

    expect($result['joker_multiplier'])->toBe(1)
        ->and($result['total'])->toBe(0);
});

// ─── Modos de jogo ───────────────────────────────────────────────────────────

test('modo atirador adiciona 2 pontos quando total de gols maior que 3', function () {
    $pool = new Pool();
    $pool->settings = ['game_mode' => 'shooter'];

    // Placar exato (10pts base) + bônus atirador (+2) = 12
    $result = $this->calculator->calculate(makeGuess(3, 2), makeFixture(3, 2), $pool);

    expect($result['game_mode_bonus'])->toBe(2)
        ->and($result['total'])->toBe(12);
});

test('modo atirador nao adiciona bonus quando total de gols e 3 ou menos', function () {
    $pool = new Pool();
    $pool->settings = ['game_mode' => 'shooter'];

    $result = $this->calculator->calculate(makeGuess(2, 1), makeFixture(2, 1), $pool);

    expect($result['game_mode_bonus'])->toBe(0)
        ->and($result['total'])->toBe(10);
});

test('modo retranqueiro adiciona 2 pontos quando total de gols menor que 2', function () {
    $pool = new Pool();
    $pool->settings = ['game_mode' => 'retranqueiro'];

    $result = $this->calculator->calculate(makeGuess(1, 0), makeFixture(1, 0), $pool);

    expect($result['game_mode_bonus'])->toBe(2)
        ->and($result['total'])->toBe(12);
});

test('modo retranqueiro adiciona 2 pontos quando visitante nao sofre gol (clean sheet)', function () {
    $pool = new Pool();
    $pool->settings = ['game_mode' => 'retranqueiro'];

    // Mandante vence 2-0: away_score=0 aciona bônus
    $result = $this->calculator->calculate(makeGuess(2, 0), makeFixture(2, 0), $pool);

    expect($result['game_mode_bonus'])->toBe(2)
        ->and($result['total'])->toBe(12);
});

test('modo classico nao adiciona bonus', function () {
    $pool = new Pool();
    $pool->settings = ['game_mode' => 'classic'];

    $result = $this->calculator->calculate(makeGuess(3, 2), makeFixture(3, 2), $pool);

    expect($result['game_mode_bonus'])->toBe(0)
        ->and($result['total'])->toBe(10);
});

// ─── Partida cancelada ────────────────────────────────────────────────────────

test('partida cancelada retorna 0 pontos para qualquer palpite', function () {
    $result = $this->calculator->calculate(makeGuess(2, 1), makeFixture(0, 0, status: 'CANC'));

    expect($result['total'])->toBe(0)
        ->and($result['base'])->toBe(0);
});

// ─── Peso de rodada ───────────────────────────────────────────────────────────

test('peso de rodada multiplica pontos apos rodada configurada', function () {
    $pool = new Pool();
    $pool->settings = [
        'game_mode'              => 'classic',
        'round_weight_enabled'   => true,
        'round_weight_start'     => 30,
        'round_weight_multiplier'=> 1.5,
    ];

    // Rodada 34 >= 30: placar exato (10) * 1.5 = 15
    $result = $this->calculator->calculate(
        makeGuess(2, 1),
        makeFixture(2, 1, round: 'Regular Season - 34'),
        $pool
    );

    expect($result['round_weight'])->toBe(1.5)
        ->and($result['total'])->toBe(15);
});

test('pontuacao customizada pelo criador do bolao', function () {
    $pool = new Pool();
    $pool->settings = [
        'game_mode' => 'classic',
        'scoring'   => [
            'exact_score'      => 15,
            'winner_plus_diff' => 10,
            'winner_only'      => 6,
            'draw_not_exact'   => 3,
            'wrong'            => 0,
        ],
    ];

    $result = $this->calculator->calculate(makeGuess(2, 1), makeFixture(2, 1), $pool);

    expect($result['base'])->toBe(15)
        ->and($result['total'])->toBe(15);
});
