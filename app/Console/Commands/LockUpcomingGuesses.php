<?php

namespace App\Console\Commands;

use App\Events\GuessLocked;
use App\Jobs\SendPushNotificationJob;
use App\Models\Fixture;
use App\Models\Guess;
use Carbon\Carbon;
use Illuminate\Console\Command;

class LockUpcomingGuesses extends Command
{
    protected $signature = 'arena:lock-upcoming-guesses';
    protected $description = 'Bloqueia palpites de jogos que começam em até 5 minutos (roda a cada 1 min via scheduler)';

    public function handle(): int
    {
        $cutoff = Carbon::now()->addMinutes(5);

        $fixtures = Fixture::where('status', 'NS')
            ->where('date', '<=', $cutoff)
            ->where('date', '>', Carbon::now())
            ->get();

        if ($fixtures->isEmpty()) {
            return self::SUCCESS;
        }

        $fixtureIds = $fixtures->pluck('id');
        $now        = Carbon::now();

        Guess::whereIn('fixture_id', $fixtureIds)
            ->where('is_locked', false)
            ->chunkById(200, function ($guesses) use ($now, $fixtures) {
                foreach ($guesses as $guess) {
                    $guess->update([
                        'is_locked' => true,
                        'locked_at' => $now,
                    ]);

                    GuessLocked::dispatch($guess);

                    // Push: avisa que o jogo está começando
                    $fixture = $fixtures->firstWhere('id', $guess->fixture_id);
                    if ($fixture) {
                        SendPushNotificationJob::dispatch(
                            $guess->user_id,
                            '⚽ Jogo começando!',
                            "Palpites bloqueados: {$fixture->home_team_name} × {$fixture->away_team_name}",
                            ['url' => '/palpites']
                        )->onQueue('notifications');
                    }
                }
            });

        $this->line("Palpites bloqueados para " . $fixtures->count() . " jogos próximos.");

        return self::SUCCESS;
    }
}
