<?php

use App\Events\MatchFinished;
use App\Models\Fixture;
use App\Models\League;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

function fdMatch(array $overrides = []): array
{
    return array_replace_recursive([
        'id'       => 9001,
        'utcDate'  => '2026-05-10T23:00:00Z',
        'status'   => 'SCHEDULED',
        'matchday' => 7,
        'homeTeam' => ['id' => 1, 'name' => 'Casa FC', 'crest' => null],
        'awayTeam' => ['id' => 2, 'name' => 'Fora FC', 'crest' => null],
        'score'    => ['fullTime' => ['home' => null, 'away' => null], 'halfTime' => ['home' => null, 'away' => null]],
    ], $overrides);
}

function bsaLeague(): League
{
    return League::create([
        'api_id' => 'BSA', 'name' => 'Brasileirão', 'country' => 'Brazil',
        'type' => 'LEAGUE', 'is_active' => true, 'current_season' => 2026,
    ]);
}

afterEach(fn () => Carbon::setTestNow());

it('grava a data do jogo em UTC, sem deslocar 3h', function () {
    bsaLeague();
    Http::fake(['*/competitions/BSA/matches*' => Http::response(['matches' => [fdMatch()]])]);

    $this->artisan('arena:sync-season', ['competition' => 'BSA', 'season' => 2026])->assertSuccessful();

    expect(Fixture::firstWhere('api_id', 9001)->date->toIso8601ZuluString())
        ->toBe('2026-05-10T23:00:00Z');
});

it('finaliza jogo que terminou depois da meia-noite UTC', function () {
    Event::fake([MatchFinished::class]);
    $league = bsaLeague();
    Fixture::create([
        'api_id' => 9001, 'league_id' => $league->id, 'season' => 2026, 'round' => 'Regular Season - 7',
        'date' => Carbon::parse('2026-05-10T23:00:00Z'), 'status' => 'LIVE',
        'home_team_name' => 'Casa FC', 'away_team_name' => 'Fora FC',
    ]);
    // 00:55 UTC do dia seguinte: o jogo já não está no "dia de hoje".
    Carbon::setTestNow('2026-05-11 00:55:00');

    Http::fake(['*/competitions/BSA/matches*' => Http::response(['matches' => [fdMatch([
        'status' => 'FINISHED',
        'score'  => ['fullTime' => ['home' => 2, 'away' => 1], 'halfTime' => ['home' => 1, 'away' => 0]],
    ])]])]);

    $this->artisan('arena:sync-results')->assertSuccessful();

    Http::assertSent(fn ($r) => $r['dateFrom'] === '2026-05-10' && $r['dateTo'] === '2026-05-11');
    expect(Fixture::firstWhere('api_id', 9001))
        ->status->toBe('FT')
        ->home_score->toBe(2);
    Event::assertDispatched(MatchFinished::class);
});
