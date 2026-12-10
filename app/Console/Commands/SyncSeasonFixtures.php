<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncSeasonFixtures extends Command
{
    protected $signature = 'arena:sync-season
        {competition? : Código da competição, ex: BSA (vazio = todas as ligas ativas)}
        {season? : Ano da temporada (vazio = temporada atual da liga)}';
    protected $description = 'Camada 1 Smart Sync: importa/atualiza todos os jogos de uma liga/temporada (datas, remarcações, status)';

    public function handle(FootballDataService $api): int
    {
        if (! $this->argument('competition')) {
            // Modo diário do scheduler: uma chamada por liga ativa
            $ok = true;
            foreach (League::where('is_active', true)->whereNotNull('current_season')->get() as $league) {
                $ok = $this->syncLeague($api, $league->api_id, (int) $league->current_season) === self::SUCCESS && $ok;
            }
            return $ok ? self::SUCCESS : self::FAILURE;
        }

        return $this->syncLeague(
            $api,
            strtoupper(trim($this->argument('competition'))),
            (int) ($this->argument('season') ?: League::where('api_id', strtoupper(trim($this->argument('competition'))))->value('current_season')),
        );
    }

    private function syncLeague(FootballDataService $api, string $code, int $season): int
    {

        $league = League::where('api_id', $code)->first();

        if (! $league) {
            $this->error("Liga com api_id='{$code}' não encontrada no banco. Rode primeiro: php artisan arena:import-league {$code} {$season}");
            return self::FAILURE;
        }

        $this->info("Sincronizando {$league->name} ({$code}), temporada {$season}...");

        $fixtures = $api->getFixtures($code, $season);

        if (empty($fixtures)) {
            $this->warn('Nenhum jogo retornado pela API.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar(count($fixtures));
        $bar->start();

        $upserted = 0;

        foreach ($fixtures as $item) {
            $f     = $item['fixture'];
            $teams = $item['teams'];
            $goals = $item['goals'];
            $score = $item['score'];
            $rnd   = $item['league'];

            $existing  = Fixture::firstWhere('api_id', $f['id']);
            $oldStatus = $existing?->status;

            $fixture = Fixture::updateOrCreate(
                ['api_id' => $f['id']],
                [
                    'league_id'        => $league->id,
                    'season'           => $season,
                    'round'            => $rnd['round'] ?? null,
                    'date'             => Carbon::parse($f['date']), // grava em UTC (fuso do app)
                    'timezone'         => 'America/Sao_Paulo',
                    'home_team_api_id' => $teams['home']['id']   ?? null,
                    'home_team_name'   => $teams['home']['name'],
                    'home_team_logo'   => $teams['home']['logo'] ?? null,
                    'away_team_api_id' => $teams['away']['id']   ?? null,
                    'away_team_name'   => $teams['away']['name'],
                    'away_team_logo'   => $teams['away']['logo'] ?? null,
                    'home_score'       => $goals['home'],
                    'away_score'       => $goals['away'],
                    'home_score_ht'    => $score['halftime']['home'],
                    'away_score_ht'    => $score['halftime']['away'],
                    'status'           => $f['status']['short'],
                    'elapsed_minutes'  => $f['status']['elapsed'],
                ]
            );

            // Jogo que o sync de resultados perdeu (servidor fora, adiado, etc.) também é pontuado aqui.
            // Jogo novo não dispara nada: não tem palpites.
            if ($existing) {
                $fixture->applyStatusChange($oldStatus);
            }

            $upserted++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Concluído: {$upserted} jogos importados/atualizados.");

        return self::SUCCESS;
    }
}
