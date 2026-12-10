<?php

use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuessController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PalpitesController;
use App\Http\Controllers\PoolController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SeasonForecastController;
use App\Http\Controllers\UserSearchController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin'       => Route::has('login'),
        'canRegister'    => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion'     => PHP_VERSION,
    ]);
});

// Google OAuth
Route::get('auth/google/redirect', [SocialAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('auth/google/callback', [SocialAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('auth.google.callback');

// Rota pública de convite X1 (sem autenticação obrigatória)
Route::get('/x1/{token}', [ChallengeController::class, 'showByToken'])
    ->name('challenges.show.token');

// Rota pública de convite (redireciona para login se preciso)
Route::get('/join/{inviteCode}', [PoolController::class, 'join'])
    ->middleware(['auth'])
    ->name('pools.join');

// Onboarding (auth, sem verificação de email obrigatória)
Route::middleware(['auth'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'update'])->name('onboarding.update');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // Home
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Palpites (rodadas com MatchCards)
    Route::get('/palpites', [PalpitesController::class, 'index'])->name('palpites.index');

    // Guesses
    Route::post('/guesses', [GuessController::class, 'upsert'])
        ->middleware('ensure.guess.not.locked')
        ->name('guesses.upsert');
    Route::patch('/guesses/{guess}/joker', [GuessController::class, 'toggleJoker'])
        ->name('guesses.joker');

    // Bolões
    Route::get('/pools',            [PoolController::class, 'index'])->name('pools.index');
    Route::get('/pools/create',     [PoolController::class, 'create'])->name('pools.create');
    Route::post('/pools',           [PoolController::class, 'store'])->name('pools.store');
    Route::get('/pools/{pool}',     [PoolController::class, 'show'])->name('pools.show');
    Route::delete('/pools/{pool}',  [PoolController::class, 'destroy'])->name('pools.destroy');
    Route::delete('/pools/{pool}/membership', [PoolController::class, 'leave'])->name('pools.leave');

    // Rankings
    Route::get('/pools/{pool}/ranking',      [RankingController::class, 'show'])->name('rankings.show');
    Route::get('/pools/{pool}/ranking/data', [RankingController::class, 'data'])->name('rankings.data');

    // Prognóstico de Temporada
    Route::get('/pools/{pool}/forecasts',  [SeasonForecastController::class, 'index'])->name('pools.forecasts.index');
    Route::post('/pools/{pool}/forecasts', [SeasonForecastController::class, 'store'])->name('pools.forecasts.store');

    // Busca de usuários (para desafios X1)
    Route::get('/users/search', [UserSearchController::class, 'search'])->name('users.search');

    // Fixtures por liga+rodada (para o formulário de desafio)
    Route::get('/leagues/{league}/rounds',                        [ChallengeController::class, 'leagueRounds'])->name('leagues.rounds');
    Route::get('/leagues/{league}/rounds/{round}/fixtures',       [ChallengeController::class, 'roundFixtures'])->name('leagues.round.fixtures');

    // Desafios X1
    Route::get('/desafios',                      [ChallengeController::class, 'index'])->name('challenges.index');
    Route::get('/desafios/create',               [ChallengeController::class, 'create'])->name('challenges.create');
    Route::post('/desafios',                     [ChallengeController::class, 'store'])->name('challenges.store');
    Route::post('/desafios/{challenge}/accept',  [ChallengeController::class, 'accept'])->name('challenges.accept');
    Route::post('/desafios/{challenge}/decline', [ChallengeController::class, 'decline'])->name('challenges.decline');
    Route::post('/desafios/{challenge}/cancel',  [ChallengeController::class, 'cancel'])->name('challenges.cancel');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/push-subscription', [ProfileController::class, 'updatePushSubscription'])->name('profile.push-subscription');
});

require __DIR__.'/auth.php';
