<?php

use App\Http\Controllers\Api\LeagueApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/home', [LeagueApiController::class, 'home']);
    Route::get('/news', [LeagueApiController::class, 'newsIndex']);
    Route::get('/news/{slug}', [LeagueApiController::class, 'newsShow']);
    Route::get('/results', [LeagueApiController::class, 'results']);
    Route::get('/rounds/{round}/{season?}', [LeagueApiController::class, 'round'])->whereNumber('round');
    Route::get('/matches/{match}', [LeagueApiController::class, 'matchShow']);
    Route::post('/matches/{match}/motm-vote', [LeagueApiController::class, 'voteMotm']);
    Route::get('/standings', [LeagueApiController::class, 'standings']);
    Route::get('/scorers', [LeagueApiController::class, 'scorers']);
    Route::get('/transfers', [LeagueApiController::class, 'transfers']);
    Route::get('/clubs', [LeagueApiController::class, 'clubsIndex']);
    Route::get('/clubs/{slug}', [LeagueApiController::class, 'clubsShow']);
    Route::get('/players/{member}', [LeagueApiController::class, 'playerShow']);
    Route::get('/notifications/feed', [LeagueApiController::class, 'notificationsFeed']);
});
