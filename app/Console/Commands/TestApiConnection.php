<?php

namespace App\Console\Commands;

use App\Services\FootballDataService;
use Illuminate\Console\Command;

class TestApiConnection extends Command
{
    protected $signature   = 'arena:test-api';
    protected $description = 'Testa a conexão com football-data.org e exibe informações da conta';

    public function handle(FootballDataService $api): int
    {
        $token   = config('services.football_data.token');
        $baseUrl = config('services.football_data.base_url');

        if (empty($token)) {
            $this->error('FOOTBALL_DATA_TOKEN não configurado! Edite o .env e rode: php artisan config:clear');
            return self::FAILURE;
        }

        $this->info("Testando conexão com: {$baseUrl}");
        $this->line('Token: ' . substr($token, 0, 6) . str_repeat('*', max(0, strlen($token) - 6)));
        $this->newLine();

        $result = $api->getAccountStatus();

        if (! $result['ok']) {
            $this->error("Falha HTTP {$result['status']}: " . json_encode($result['body']));
            return self::FAILURE;
        }

        $this->components->twoColumnDetail('<fg=green>Status</>', 'OK ✓');
        $this->newLine();

        // Testa acesso ao Brasileirão Série A
        $this->info('Testando acesso ao Brasileirão Série A (BSA)…');
        $comp = $api->getCompetition('BSA');

        if ($comp) {
            $this->components->twoColumnDetail('Competição', $comp['name'] ?? '?');
            $this->components->twoColumnDetail('País',       $comp['area']['name'] ?? '?');
            $currentSeason = collect($comp['seasons'] ?? [])->firstWhere('currentMatchday', '!=', null);
            if ($currentSeason) {
                $this->components->twoColumnDetail('Temporada atual', ($currentSeason['startDate'] ?? '?') . ' → ' . ($currentSeason['endDate'] ?? '?'));
                $this->components->twoColumnDetail('Rodada atual',    $currentSeason['currentMatchday'] ?? '?');
            }
        } else {
            $this->warn('Não foi possível buscar detalhes do BSA.');
        }

        $this->newLine();
        $this->info('Busca os primeiros 3 jogos da temporada 2026…');
        $fixtures = $api->getFixtures('BSA', 2026);

        if (empty($fixtures)) {
            $this->warn('Sem jogos retornados para BSA/2026.');
        } else {
            $this->components->twoColumnDetail('Total de jogos', (string) count($fixtures));
            foreach (array_slice($fixtures, 0, 3) as $f) {
                $this->line(sprintf(
                    '  Rodada %s  |  %s  x  %s  |  %s',
                    $f['league']['round'] ?? '?',
                    $f['teams']['home']['name'],
                    $f['teams']['away']['name'],
                    $f['fixture']['status']['short'],
                ));
            }
        }

        return self::SUCCESS;
    }
}
