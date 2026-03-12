<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncDailyPredictions extends Command
{
    protected $signature = 'arena:sync-predictions';
    protected $description = 'Probabilidades (feature desabilitada ao usar football-data.org)';

    public function handle(): int
    {
        $this->warn('O endpoint de predições não está disponível na football-data.org.');
        $this->line('Esta funcionalidade estava atrelada ao api-sports.io e pode ser reimplementada futuramente.');
        return self::SUCCESS;
    }
}
