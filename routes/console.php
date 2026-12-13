<?php

use App\Models\LeagueMatch;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    LeagueMatch::autoStartDueMatches();
    LeagueMatch::autoFinishElapsedMatches();
})->everyMinute()->name('matches:auto-lifecycle')->withoutOverlapping();
