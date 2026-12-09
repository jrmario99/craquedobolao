<?php

use App\Jobs\CalculatePointsJob;
use App\Jobs\LiquidateChallengesJob;
use App\Jobs\SendPushNotificationJob;
use App\Jobs\UpdateRankingCacheJob;

// Antes, `public string $queue` nos jobs gerava erro fatal ao carregar a classe.
it('carrega os jobs e mantém as filas esperadas', function (object $job, string $queue) {
    expect($job->queue)->toBe($queue);
})->with([
    'pontos'       => [fn () => new CalculatePointsJob(1), 'points'],
    'liquidação'   => [fn () => new LiquidateChallengesJob(1), 'points'],
    'ranking'      => [fn () => new UpdateRankingCacheJob(1), 'rankings'],
    'notificações' => [fn () => new SendPushNotificationJob(1, 't', 'b'), 'notifications'],
]);
