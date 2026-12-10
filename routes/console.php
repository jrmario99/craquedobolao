<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Camada 1: datas, remarcações e jogos perdidos de todas as ligas ativas (1 chamada por liga)
Schedule::command('arena:sync-season')->dailyAt('04:00')->withoutOverlapping();

// Camada 2: probabilidades diárias às 03:00
Schedule::command('arena:sync-predictions')->dailyAt('03:00');

// Camada 3: resultados a cada 2 min. Sem jogo na janela, o comando sai sem chamar a API;
// com jogo, é 1 chamada por liga (limite grátis: 10/min).
Schedule::command('arena:sync-results')->everyTwoMinutes()->withoutOverlapping();

// Bloqueio de palpites: a cada 1 minuto
Schedule::command('arena:lock-upcoming-guesses')->everyMinute();
