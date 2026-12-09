<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Wrapper para a API football-data.org v4.
 *
 * Normaliza as respostas para o mesmo formato interno já usado pelo projeto
 * (compatível com ApiFootballService), minimizando mudanças nos commands.
 *
 * Documentação: https://www.football-data.org/documentation/quickstart
 */
class FootballDataService
{
    private string $baseUrl;
    private string $token;

    // Status football-data.org → formato interno (padrão api-football)
    private const STATUS_MAP = [
        'SCHEDULED'  => 'NS',
        'TIMED'      => 'NS',
        'IN_PLAY'    => 'LIVE',
        'PAUSED'     => 'HT',
        'FINISHED'   => 'FT',
        'CANCELLED'  => 'CANC',
        'POSTPONED'  => 'PST',
        'SUSPENDED'  => 'SUSP',
        'AWARDED'    => 'FT',
    ];

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.football_data.base_url', 'https://api.football-data.org/v4'), '/');
        $this->token   = config('services.football_data.token', '');
    }

    // ── Métodos públicos ────────────────────────────────────────────────────

    /**
     * Retorna todos os jogos de uma liga/temporada.
     * $competitionCode ex: "BSA" (Brasileirão Série A)
     */
    public function getFixtures(string $competitionCode, int $season): array
    {
        $data = $this->get("competitions/{$competitionCode}/matches", ['season' => $season]);
        return $this->normalizeMatches($data['matches'] ?? []);
    }

    /**
     * Retorna jogos de uma data específica para uma competição.
     */
    public function getFixturesByDate(string $date, string $competitionCode, ?string $dateTo = null): array
    {
        $data = $this->get("competitions/{$competitionCode}/matches", [
            'dateFrom' => $date,
            'dateTo'   => $dateTo ?? $date,
        ]);
        return $this->normalizeMatches($data['matches'] ?? []);
    }

    /**
     * Retorna jogos ao vivo de uma competição.
     */
    public function getLiveFixtures(string $competitionCode): array
    {
        $data = $this->get("competitions/{$competitionCode}/matches", [
            'status' => 'IN_PLAY,PAUSED',
        ]);
        return $this->normalizeMatches($data['matches'] ?? []);
    }

    /**
     * Retorna metadados de uma competição.
     */
    public function getCompetition(string $code): ?array
    {
        $data = $this->get("competitions/{$code}");
        return empty($data['id']) ? null : $data;
    }

    /**
     * Retorna a classificação final de uma competição/temporada.
     * Usado pelo comando arena:resolve-forecasts para determinar
     * campeão, top4, rebaixados, melhor ataque e melhor defesa.
     *
     * Retorna array de teams ordenados por posição:
     * [['position'=>1,'team_id'=>..,'name'=>..,'logo'=>..,'won'=>..,'draw'=>..,'lost'=>..,'goals_for'=>..,'goals_against'=>..], ...]
     */
    public function getStandings(string $competitionCode, int $season): array
    {
        $data = $this->get("competitions/{$competitionCode}/standings", ['season' => $season]);

        // football-data.org retorna standings com múltiplos grupos; pegamos o TOTAL
        $standings = $data['standings'] ?? [];

        $total = collect($standings)->first(fn ($s) => ($s['type'] ?? '') === 'TOTAL');
        $table = $total['table'] ?? ($standings[0]['table'] ?? []);

        return array_map(fn (array $row) => [
            'position'       => $row['position'],
            'team_id'        => $row['team']['id'] ?? null,
            'name'           => $row['team']['name'] ?? '',
            'logo'           => $row['team']['crest'] ?? null,
            'played'         => $row['playedGames'] ?? 0,
            'won'            => $row['won'] ?? 0,
            'draw'           => $row['draw'] ?? 0,
            'lost'           => $row['lost'] ?? 0,
            'goals_for'      => $row['goalsFor'] ?? 0,
            'goals_against'  => $row['goalsAgainst'] ?? 0,
            'points'         => $row['points'] ?? 0,
        ], $table);
    }

    /**
     * Retorna os times de uma competição.
     * $competitionCode ex: "BSA" (Brasileirão Série A)
     */
    public function getTeams(string $competitionCode): array
    {
        $data = $this->get("competitions/{$competitionCode}/teams");
        $teams = $data['teams'] ?? [];

        return array_map(fn(array $t) => [
            'id'        => $t['id'],
            'name'      => $t['shortName'] ?? $t['name'] ?? '',
            'full_name' => $t['name'] ?? '',
            'logo'      => $t['crest'] ?? null,
        ], $teams);
    }

    /**
     * Verifica se o token está configurado e a API responde.
     */
    public function getAccountStatus(): array
    {
        $resp = Http::withHeaders(['X-Auth-Token' => $this->token])
            ->get("{$this->baseUrl}/competitions/BSA");

        return [
            'ok'     => $resp->successful(),
            'status' => $resp->status(),
            'body'   => $resp->json(),
        ];
    }

    // ── HTTP ────────────────────────────────────────────────────────────────

    private function get(string $endpoint, array $params = []): array
    {
        $response = Http::withHeaders([
            'X-Auth-Token' => $this->token,
        ])->get("{$this->baseUrl}/{$endpoint}", $params);

        if ($response->failed()) {
            Log::error('football-data.org request failed', [
                'endpoint' => $endpoint,
                'params'   => $params,
                'status'   => $response->status(),
                'body'     => $response->body(),
            ]);
            return [];
        }

        return $response->json() ?? [];
    }

    // ── Normalização ────────────────────────────────────────────────────────

    /**
     * Converte array de matches da football-data.org para o formato interno.
     */
    private function normalizeMatches(array $matches): array
    {
        return array_values(array_map(fn (array $m) => $this->normalizeMatch($m), $matches));
    }

    private function normalizeMatch(array $m): array
    {
        $statusShort = self::STATUS_MAP[$m['status'] ?? 'SCHEDULED'] ?? 'NS';
        $isLive      = in_array($statusShort, ['LIVE', 'HT']);
        $matchday    = $m['matchday'] ?? null;

        return [
            'fixture' => [
                'id'       => $m['id'],
                'date'     => $m['utcDate'] ?? null,
                'timezone' => 'UTC',
                'status'   => [
                    'short'   => $statusShort,
                    'elapsed' => $isLive ? ($m['minute'] ?? null) : null,
                ],
            ],
            'league' => [
                // Mesmo formato do api-football: "Regular Season - N"
                'round' => $matchday !== null ? "Regular Season - {$matchday}" : null,
            ],
            'teams' => [
                'home' => [
                    'id'   => $m['homeTeam']['id']    ?? null,
                    'name' => $m['homeTeam']['name']  ?? '',
                    'logo' => $m['homeTeam']['crest'] ?? null,
                ],
                'away' => [
                    'id'   => $m['awayTeam']['id']    ?? null,
                    'name' => $m['awayTeam']['name']  ?? '',
                    'logo' => $m['awayTeam']['crest'] ?? null,
                ],
            ],
            'goals' => [
                'home' => $m['score']['fullTime']['home'] ?? null,
                'away' => $m['score']['fullTime']['away'] ?? null,
            ],
            'score' => [
                'halftime' => [
                    'home' => $m['score']['halfTime']['home'] ?? null,
                    'away' => $m['score']['halfTime']['away'] ?? null,
                ],
            ],
        ];
    }
}
