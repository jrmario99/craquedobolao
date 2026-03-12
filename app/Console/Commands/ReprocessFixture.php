<?php

namespace App\Console\Commands;

use App\Events\MatchFinished;
use App\Models\Fixture;
use Illuminate\Console\Command;

class ReprocessFixture extends Command
{
    protected $signature = 'arena:reprocess-fixture {id : ID local da partida} {--force : Permite reprocessar mesmo se já processada}';
    protected $description = 'Reprocessa pontos de uma partida já finalizada (útil para correções manuais)';

    public function handle(): int
    {
        $fixture = Fixture::find($this->argument('id'));

        if (! $fixture) {
            $this->error("Partida ID {$this->argument('id')} não encontrada.");
            return self::FAILURE;
        }

        if ($fixture->status !== 'FT') {
            $this->error("Partida não está finalizada (status: {$fixture->status}).");
            return self::FAILURE;
        }

        if ($fixture->points_processed && ! $this->option('force')) {
            $this->error("Partida já foi processada. Use --force para reprocessar.");
            return self::FAILURE;
        }

        if ($this->option('force') && $fixture->points_processed) {
            $this->warn("Reprocessando partida já processada (--force ativo).");
            $fixture->update(['points_processed' => false, 'points_processed_at' => null]);
        }

        $this->info("Disparando MatchFinished para: {$fixture->home_team_name} x {$fixture->away_team_name} ({$fixture->home_score}-{$fixture->away_score})");

        MatchFinished::dispatch($fixture);

        $this->info('Evento disparado. O job CalculatePointsJob será processado pela fila.');

        return self::SUCCESS;
    }
}
