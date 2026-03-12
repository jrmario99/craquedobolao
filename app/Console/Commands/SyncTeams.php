<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use Illuminate\Console\Command;

class SyncTeams extends Command
{
    protected $signature   = 'arena:sync-teams {competition? : Código da competição (ex: BSA). Se omitido, sincroniza todos.}';
    protected $description = 'Popula/atualiza a tabela teams a partir dos fixtures já importados (sem chamada à API).';

    public function handle(): int
    {
        $code = $this->argument('competition')
            ? strtoupper(trim($this->argument('competition')))
            : null;

        $query = Fixture::query();

        if ($code) {
            $league = League::where('api_id', $code)->first();
            if (! $league) {
                $this->error("Liga '{$code}' não encontrada no banco.");
                return self::FAILURE;
            }
            $query->where('league_id', $league->id);
        }

        // Coleta times únicos (home + away) dos fixtures
        $teams = [];

        $query->select(
            'home_team_api_id', 'home_team_name', 'home_team_logo',
            'away_team_api_id', 'away_team_name', 'away_team_logo'
        )->cursor()->each(function ($f) use (&$teams) {
            if ($f->home_team_api_id) {
                $teams[$f->home_team_api_id] = [
                    'api_id'   => $f->home_team_api_id,
                    'name'     => $f->home_team_name,
                    'logo_url' => $f->home_team_logo,
                ];
            }
            if ($f->away_team_api_id) {
                $teams[$f->away_team_api_id] = [
                    'api_id'   => $f->away_team_api_id,
                    'name'     => $f->away_team_name,
                    'logo_url' => $f->away_team_logo,
                ];
            }
        });

        if (empty($teams)) {
            $this->warn('Nenhum time encontrado nos fixtures. Execute arena:import-league primeiro.');
            return self::SUCCESS;
        }

        $this->info(count($teams) . ' times únicos encontrados. Sincronizando…');
        $bar = $this->output->createProgressBar(count($teams));
        $bar->start();

        $upserted = 0;
        foreach ($teams as $team) {
            Team::updateOrCreate(
                ['api_id' => $team['api_id']],
                [
                    'name'     => $team['name'],
                    'logo_url' => $team['logo_url'],
                ]
            );
            $upserted++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->components->twoColumnDetail('Times sincronizados', "<fg=green>{$upserted}</>");

        return self::SUCCESS;
    }
}
