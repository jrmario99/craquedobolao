<?php

namespace App\Listeners;

use App\Events\MatchFinished;
use App\Jobs\CalculatePointsJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class CalculatePoints implements ShouldQueue
{
    public string $queue = 'points';

    public function handle(MatchFinished $event): void
    {
        CalculatePointsJob::dispatch($event->fixture->id);
    }
}
