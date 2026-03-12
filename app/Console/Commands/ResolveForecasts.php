<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Models\Pool;
use App\Models\SeasonForecast;
use App\Models\Team;
use App\Services\FootballDataService;
use Illuminate\Console\Command;

/**
 * Resolve os prognósticos de temporada para uma liga/temporada.
 *
 * Busca a classificação final via football-data.org e atribui pontos
 * a cada SeasonForecast correto, marcando resolved_at.
 *
 * Uso: php artisan arena:resolve-forecasts {competition} {season}
 * Ex:  php artisan arena:resolve-forecasts BSA 2025
 */
class ResolveForecasts extends Command
{
    protected $signature   = 'arena:resolve-forecasts {competition : Código da competição (ex: BSA)} {season : Temporada (ex: 2025)}';
    protected $description = 'Resolve os prognósticos de temporada atribuindo pontos com base na classificação final.';

    public function __construct(private readonly FootballDataService $footballData)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $code   = strtoupper($this->argument('competition'));
        $season = (int) $this->argument('season');

        $this->info("Buscando classificação de {$code} — temporada {$season}...");

        $standings = $this->footballData->getStandings($code, $season);

        if (empty($standings)) {
            $this->error('Nenhuma classificação retornada pela API. Verifique o código e a temporada.');
            return self::FAILURE;
        }

        $league = League::where('api_code', $code)->first();

        if (! $league) {
            $this->error("Liga com código '{$code}' não encontrada no banco.");
            return self::FAILURE;
        }

        // Monta mapa api_team_id → team_id interno
        $apiTeamIds = array_column($standings, 'team_id');
        $teamMap    = Team::whereIn('api_id', $apiTeamIds)
            ->pluck('id', 'api_id');

        // Determina os vencedores de cada categoria
        $leagueType = strtoupper($league->type ?? 'LEAGUE');

        $resolved = $this->buildResolved($standings, $teamMap, $leagueType);

        if (empty($resolved)) {
            $this->warn('Não foi possível determinar os vencedores. Verifique a classificação.');
            return self::FAILURE;
        }

        $this->table(
            ['Tipo', 'Posição', 'Time (api_id)'],
            array_map(fn ($r) => [$r['type'], $r['position'] ?? '-', $r['team_id'] ?? '?'], $resolved)
        );

        // Busca todos os bolões que usam esta liga/temporada com forecast habilitado
        $pools = Pool::where('league_id', $league->id)
            ->where('season', $season)
            ->whereJsonContains('settings->forecast_enabled', true)
            ->get();

        $this->info("Resolvendo para {$pools->count()} bolão(ões)...");

        $totalResolved = 0;

        foreach ($pools as $pool) {
            $forecastPoints = $pool->settings['forecast_points'] ?? [];

            foreach ($resolved as $winner) {
                $type     = $winner['type'];
                $position = $winner['position'] ?? null;
                $teamId   = $winner['team_id'];

                if (! $teamId) {
                    continue;
                }

                $pointsForType = $forecastPoints[$type] ?? 0;

                $updated = SeasonForecast::where('pool_id', $pool->id)
                    ->where('type', $type)
                    ->where('team_id', $teamId)
                    ->whereNull('resolved_at')
                    ->when($position !== null, fn ($q) => $q->where('position', $position))
                    ->update([
                        'points_awarded' => $pointsForType,
                        'resolved_at'    => now(),
                    ]);

                $totalResolved += $updated;
            }
        }

        $this->info("✅ {$totalResolved} prognóstico(s) resolvido(s) com sucesso.");

        return self::SUCCESS;
    }

    /**
     * Transforma a tabela de classificação nas categorias de prognóstico.
     */
    private function buildResolved(array $standings, $teamMap, string $leagueType): array
    {
        $resolved = [];

        // Ordena por posição (garante ordem)
        usort($standings, fn ($a, $b) => $a['position'] <=> $b['position']);

        if ($leagueType === 'CUP') {
            // Para copas: campeão (pos 1) e finalista (pos 2)
            foreach ($standings as $row) {
                $internalId = $teamMap[$row['team_id']] ?? null;

                if ($row['position'] === 1) {
                    $resolved[] = ['type' => 'champion', 'position' => null, 'team_id' => $internalId];
                } elseif ($row['position'] === 2) {
                    $resolved[] = ['type' => 'finalist', 'position' => null, 'team_id' => $internalId];
                }

                if ($row['position'] > 2) {
                    break;
                }
            }

            // top_scorer_team: não disponível via standings — requer endpoint separado (futuro)
        } else {
            // LEAGUE
            $total = count($standings);

            foreach ($standings as $row) {
                $internalId = $teamMap[$row['team_id']] ?? null;
                $pos        = $row['position'];

                if ($pos === 1) {
                    $resolved[] = ['type' => 'champion', 'position' => null, 'team_id' => $internalId];
                }

                if ($pos <= 4) {
                    $resolved[] = ['type' => 'top4', 'position' => $pos, 'team_id' => $internalId];
                }

                // Rebaixados: últimas 4 posições (para ligas de 20 times)
                // Ajuste o número conforme a liga (configurável futuramente)
                if ($pos > $total - 4) {
                    $resolved[] = ['type' => 'relegated', 'position' => $pos, 'team_id' => $internalId];
                }
            }

            // Melhor ataque: maior goals_for
            $bestAttack = collect($standings)->sortByDesc('goals_for')->first();
            if ($bestAttack) {
                $resolved[] = [
                    'type'     => 'best_attack',
                    'position' => null,
                    'team_id'  => $teamMap[$bestAttack['team_id']] ?? null,
                ];
            }

            // Melhor defesa: menor goals_against
            $bestDefense = collect($standings)->sortBy('goals_against')->first();
            if ($bestDefense) {
                $resolved[] = [
                    'type'     => 'best_defense',
                    'position' => null,
                    'team_id'  => $teamMap[$bestDefense['team_id']] ?? null,
                ];
            }

            // top_scorer_team: não disponível via standings — requer endpoint separado (futuro)
        }

        return $resolved;
    }
}
