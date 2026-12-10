<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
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

    // Fases de mata-mata vêm sem matchday: viram o nome da rodada.
    private const STAGE_NAMES = [
        'PLAYOFFS'       => 'Playoffs',
        'LAST_64'        => '32-avos de final',
        'LAST_32'        => '16-avos de final',
        'LAST_16'        => 'Oitavas de final',
        'QUARTER_FINALS' => 'Quartas de final',
        'SEMI_FINALS'    => 'Semifinal',
        'THIRD_PLACE'    => 'Disputa de 3º lugar',
        'FINAL'          => 'Final',
    ];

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
        // Lista de times quase não muda e o onboarding chamava a API a cada visita (cota de 10 req/min).
        $key   = "football_data:teams:{$competitionCode}";
        $teams = Cache::get($key);

        if ($teams === null) {
            $teams = $this->get("competitions/{$competitionCode}/teams")['teams'] ?? [];
            if ($teams) {
                Cache::put($key, $teams, now()->addDay()); // falha da API não fica em cache
            }
        }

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
        // 429 = estourou 10 req/min: espera o tempo que a API manda (X-RequestCounter-Reset) e tenta de novo.
        $response = Http::withHeaders(['X-Auth-Token' => $this->token])
            ->timeout(20)
            ->retry(2, function (int $attempt, \Throwable $e) {
                $reset = $e instanceof RequestException ? (int) $e->response->header('X-RequestCounter-Reset') : 0;
                return min(max($reset, 1), 61) * 1000;
            }, fn (\Throwable $e) => $e instanceof RequestException && $e->response->status() === 429, throw: false)
            ->get("{$this->baseUrl}/{$endpoint}", $params);

        if ($response->failed()) {
            Log::error('football-data.org request failed', [
                'endpoint' => $endpoint,
                'params'   => $params,
                'status'   => $response->status(),
                'body'     => mb_substr($response->body(), 0, 500),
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
        $stage       = $m['stage'] ?? null;
        // No mata-mata a API reusa matchday 1/2 para ida/volta: sem isso, oitavas caíam na "Rodada 1" da fase de liga.
        if (isset(self::STAGE_NAMES[$stage])) {
            $leg   = match ($matchday) { 1 => ' (ida)', 2 => ' (volta)', default => '' };
            $round = self::STAGE_NAMES[$stage] . ($stage === 'FINAL' ? '' : $leg);
        } elseif ($matchday !== null) {
            $round = "Regular Season - {$matchday}";
        } else {
            $round = $stage ? ucfirst(strtolower(str_replace('_', ' ', $stage))) : 'Fase única';
        }
        // Bolão vale o placar dos 90 min: no mata-mata o fullTime da API soma prorrogação e pênaltis.
        $final       = $m['score']['regularTime'] ?? $m['score']['fullTime'] ?? [];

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
                // Mesmo formato do api-football: "Regular Season - N" (ou nome da fase no mata-mata)
                'round' => $round,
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
                'home' => $final['home'] ?? null,
                'away' => $final['away'] ?? null,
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
