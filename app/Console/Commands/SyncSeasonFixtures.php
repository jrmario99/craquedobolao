<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncSeasonFixtures extends Command
{
    protected $signature = 'arena:sync-season {competition : Código da competição, ex: BSA} {season : Ano da temporada}';
    protected $description = 'Camada 1 Smart Sync: importa todos os jogos de uma liga/temporada';

    public function handle(FootballDataService $api): int
    {
        $code   = strtoupper(trim($this->argument('competition')));
        $season = (int) $this->argument('season');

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

            Fixture::updateOrCreate(
                ['api_id' => $f['id']],
                [
                    'league_id'        => $league->id,
                    'season'           => $season,
                    'round'            => $rnd['round'] ?? null,
                    'date'             => Carbon::parse($f['date'])->setTimezone('America/Sao_Paulo'),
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

            $upserted++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Concluído: {$upserted} jogos importados/atualizados.");

        return self::SUCCESS;
    }
}
