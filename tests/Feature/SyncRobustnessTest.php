<?php

use App\Events\MatchFinished;
use App\Models\Fixture;
use App\Models\League;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

function srMatch(array $o = []): array
{
    return array_replace_recursive([
        'id' => 7001, 'utcDate' => '2026-05-10T23:00:00Z', 'status' => 'SCHEDULED', 'matchday' => 3, 'stage' => 'REGULAR_SEASON',
        'homeTeam' => ['id' => 1, 'name' => 'Casa', 'crest' => null], 'awayTeam' => ['id' => 2, 'name' => 'Fora', 'crest' => null],
        'score' => ['fullTime' => ['home' => null, 'away' => null], 'halfTime' => ['home' => null, 'away' => null]],
    ], $o);
}

function srLeague(): League
{
    return League::create(['api_id' => 'CL', 'name' => 'Champions', 'country' => 'Europe', 'type' => 'CUP', 'is_active' => true, 'current_season' => 2026]);
}

afterEach(fn () => Carbon::setTestNow());

it('espera e tenta de novo quando a API responde 429', function () {
    Sleep::fake();
    Http::fakeSequence('*/competitions/CL/matches*')
        ->push(['message' => 'too many'], 429, ['X-RequestCounter-Reset' => '7'])
        ->push(['matches' => [srMatch()]]);

    expect(app(FootballDataService::class)->getFixtures('CL', 2026))->toHaveCount(1);
    Sleep::assertSleptTimes(1);
});

it('mata-mata ganha nome de rodada e conta o placar dos 90 minutos', function () {
    Http::fake(['*' => Http::response(['matches' => [srMatch([
        'matchday' => 2, 'stage' => 'LAST_16', 'status' => 'FINISHED',
        'score' => ['fullTime' => ['home' => 4, 'away' => 3], 'regularTime' => ['home' => 1, 'away' => 1], 'halfTime' => ['home' => 0, 'away' => 1]],
    ])]])]);

    $m = app(FootballDataService::class)->getFixtures('CL', 2026)[0];

    expect($m['league']['round'])->toBe('Oitavas de final (volta)')
        ->and($m['goals'])->toBe(['home' => 1, 'away' => 1]);
});

it('sync da temporada pontua jogo que o sync de resultados perdeu, e não jogo novo', function () {
    Event::fake([MatchFinished::class]);
    $league = srLeague();
    Fixture::create(['api_id' => 7001, 'league_id' => $league->id, 'season' => 2026, 'round' => 'Regular Season - 3',
        'date' => '2026-05-10 23:00:00', 'status' => 'NS', 'home_team_name' => 'Casa', 'away_team_name' => 'Fora']);
    $finished = ['status' => 'FINISHED', 'score' => ['fullTime' => ['home' => 2, 'away' => 0]]];
    Http::fake(['*' => Http::response(['matches' => [srMatch($finished), srMatch(['id' => 7002] + $finished)]])]);

    $this->artisan('arena:sync-season')->assertSuccessful(); // sem argumentos: todas as ligas ativas

    Event::assertDispatchedTimes(MatchFinished::class, 1);
    expect(Fixture::firstWhere('api_id', 7001)->status)->toBe('FT')
        ->and(Fixture::where('api_id', 7002)->exists())->toBeTrue();
});

it('sync da temporada atualiza a data de jogo remarcado', function () {
    $league = srLeague();
    Fixture::create(['api_id' => 7001, 'league_id' => $league->id, 'season' => 2026, 'round' => 'Regular Season - 3',
        'date' => '2026-05-10 23:00:00', 'status' => 'PST', 'home_team_name' => 'Casa', 'away_team_name' => 'Fora']);
    Http::fake(['*' => Http::response(['matches' => [srMatch(['utcDate' => '2026-06-02T19:30:00Z'])]])]);

    $this->artisan('arena:sync-season', ['competition' => 'CL'])->assertSuccessful();

    expect(Fixture::firstWhere('api_id', 7001))
        ->status->toBe('NS')
        ->date->toIso8601ZuluString()->toBe('2026-06-02T19:30:00Z');
});

it('sync de resultados não gasta cota com jogo NS antigo', function () {
    Http::fake();
    $league = srLeague();
    Fixture::create(['api_id' => 7001, 'league_id' => $league->id, 'season' => 2026, 'round' => 'R 1',
        'date' => now()->subDays(5), 'status' => 'NS', 'home_team_name' => 'Casa', 'away_team_name' => 'Fora']);

    $this->artisan('arena:sync-results')->assertSuccessful();

    Http::assertNothingSent();
});

it('guarda a lista de times em cache (onboarding)', function () {
    Http::fake(['*' => Http::response(['teams' => [['id' => 1, 'shortName' => 'Casa', 'crest' => null]]])]);
    $api = app(FootballDataService::class);

    $api->getTeams('BSA');
    $api->getTeams('BSA');

    Http::assertSentCount(1);
});
