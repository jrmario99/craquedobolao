<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ImportLeague extends Command
{
    protected $signature   = 'arena:import-league {competition : Código da competição, ex: BSA} {season : Ano da temporada, ex: 2026}';
    protected $description = 'Importa (ou atualiza) uma liga e todos os seus jogos via football-data.org';

    public function handle(FootballDataService $api): int
    {
        $code   = strtoupper(trim($this->argument('competition')));
        $season = (int) $this->argument('season');
        $token  = config('services.football_data.token');

        if (empty($token)) {
            $this->error('FOOTBALL_DATA_TOKEN não configurado no .env!');
            return self::FAILURE;
        }

        // ── 1. Busca metadados da competição ─────────────────────────────
        $this->info("Buscando metadados da competição {$code}…");

        $comp = $api->getCompetition($code);

        if (! $comp) {
            $this->error("Competição '{$code}' não encontrada. Verifique o código (ex: BSA, PL, BL1).");
            return self::FAILURE;
        }

        // ── 2. Cria / atualiza liga no banco ─────────────────────────────
        $league = League::updateOrCreate(
            ['api_id' => $code],
            [
                'name'           => $comp['name'],
                'country'        => $comp['area']['name'] ?? null,
                'logo_url'       => $comp['emblem']       ?? null,
                'type'           => $comp['type']         ?? 'LEAGUE',
                'is_active'      => true,
                'current_season' => $season,
            ]
        );

        $action = $league->wasRecentlyCreated ? 'criada' : 'atualizada';
        $this->components->twoColumnDetail("Liga {$action}", "<fg=green>{$league->name} (id={$league->id})</>");

        // ── 3. Busca fixtures ─────────────────────────────────────────────
        $this->info("Buscando jogos da temporada {$season}…");

        $fixtures = $api->getFixtures($code, $season);

        if (empty($fixtures)) {
            $this->warn('Nenhum jogo retornado. Verifique se a competição/temporada existe e o plano permite acesso.');
            return self::SUCCESS;
        }

        $this->info(count($fixtures) . " jogos encontrados. Importando…");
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
        $this->newLine(2);
        $this->components->twoColumnDetail('Jogos importados', "<fg=green>{$upserted}</>");
        $this->newLine();

        // Popula tabela de times a partir dos fixtures recém-importados
        $this->call('arena:sync-teams', ['competition' => $code]);

        $this->line("<fg=yellow>Próximos passos:</>");
        $this->line("  Crie um bolão usando a liga <fg=cyan>{$league->name}</> (temporada {$season}).");

        return self::SUCCESS;
    }
}
