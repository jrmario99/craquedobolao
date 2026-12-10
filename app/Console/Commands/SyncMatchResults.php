<?php

namespace App\Console\Commands;

use App\Events\MatchFinished;
use App\Models\Challenge;
use App\Events\MatchUpdated;
use App\Models\Fixture;
use App\Models\League;
use App\Services\FootballDataService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncMatchResults extends Command
{
    protected $signature = 'arena:sync-results';
    protected $description = 'Camada 3 Smart Sync: atualiza resultados de jogos ao vivo e de hoje';

    private const LIVE_STATUSES   = ['LIVE', 'HT'];
    private const ACTIVE_STATUSES = ['NS', 'LIVE', 'HT'];

    public function handle(FootballDataService $api): int
    {
        $this->info('Sincronizando resultados...');

        $fixtures = Fixture::whereIn('status', self::ACTIVE_STATUSES)
            ->where('date', '<=', Carbon::now()->addHours(2))
            ->with('league')
            ->get();

        if ($fixtures->isEmpty()) {
            $this->info('Nenhum jogo ativo no momento.');
            return self::SUCCESS;
        }

        $this->line("Jogos ativos: {$fixtures->count()}");

        // Agrupa por competition code (league.api_id)
        $competitionCodes = $fixtures->pluck('league.api_id')->unique()->filter()->values();
        $updated  = 0;
        $finished = 0;

        foreach ($competitionCodes as $code) {
            // Ontem→hoje (UTC): jogo das 21h de Brasília termina no dia seguinte em UTC.
            $results = $api->getFixturesByDate(
                Carbon::yesterday()->toDateString(),
                $code,
                Carbon::today()->toDateString(),
            );

            foreach ($results as $item) {
                $f     = $item['fixture'];
                $goals = $item['goals'];
                $score = $item['score'];

                $fixture = $fixtures->firstWhere('api_id', $f['id']);

                if (! $fixture) {
                    continue;
                }

                $newStatus   = $f['status']['short'];
                $wasFinished = $fixture->status !== 'FT' && $newStatus === 'FT';

                $fixture->update([
                    'home_score'      => $goals['home'],
                    'away_score'      => $goals['away'],
                    'home_score_ht'   => $score['halftime']['home'],
                    'away_score_ht'   => $score['halftime']['away'],
                    'status'          => $newStatus,
                    'elapsed_minutes' => $f['status']['elapsed'],
                ]);

                $updated++;

                // Jogo cancelado não tem vencedor: desafios em aberto são cancelados.
                if ($newStatus === 'CANC') {
                    Challenge::where('fixture_id', $fixture->id)
                        ->whereIn('status', ['pending', 'accepted'])
                        ->update(['status' => 'cancelled']);
                }

                $fresh = $fixture->fresh();

                if ($wasFinished && ! $fixture->points_processed) {
                    MatchFinished::dispatch($fresh);
                    $finished++;
                    $this->line("Jogo finalizado: {$fixture->home_team_name} x {$fixture->away_team_name} ({$goals['home']}-{$goals['away']})");
                } elseif (in_array($newStatus, self::LIVE_STATUSES)) {
                    // Broadcast placar parcial para clientes conectados
                    MatchUpdated::dispatch($fresh);
                }
            }
        }

        $this->info("Resultados atualizados: {$updated} jogos, {$finished} finalizados.");

        return self::SUCCESS;
    }
}
