<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ClubController as AdminClubController;
use App\Http\Controllers\Admin\ClubMemberController as AdminClubMemberController;
use App\Http\Controllers\Admin\CompetitionController as AdminCompetitionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MatchController as AdminMatchController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\ScorerController as AdminScorerController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StandingController as AdminStandingController;
use App\Http\Controllers\Admin\TransferController as AdminTransferController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\ScorerController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TransferController;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;

// Administration Routes
Route::prefix('admin')->name('admin.')->middleware('set.locale')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/recalculate', [DashboardController::class, 'recalculate'])->name('recalculate');
        Route::post('/regenerate-slugs', [DashboardController::class, 'regenerateSlugs'])->name('regenerate-slugs');
        Route::delete('/clubs/destroy-selected', [AdminClubController::class, 'destroySelected'])->name('clubs.destroy-selected');
        Route::post('/clubs/compress-logos', [AdminClubController::class, 'compressLogos'])->name('clubs.compress-logos');
        Route::post('/clubs/{club}/coach-changes', [AdminClubController::class, 'storeCoachChange'])->name('clubs.coach-changes.store');
        Route::delete('/clubs/{club}/coach-changes/{coachChange}', [AdminClubController::class, 'destroyCoachChange'])->name('clubs.coach-changes.destroy');
        Route::resource('clubs', AdminClubController::class)->except(['show']);
        Route::resource('competitions', AdminCompetitionController::class)->except(['show']);
        Route::delete('/members/destroy-selected', [AdminClubMemberController::class, 'destroySelected'])->name('members.destroy-selected');
        Route::post('/members/compress-photos', [AdminClubMemberController::class, 'compressPhotos'])->name('members.compress-photos');
        Route::resource('members', AdminClubMemberController::class)->except(['show']);
        Route::delete('/news/destroy-selected', [AdminNewsController::class, 'destroySelected'])->name('news.destroy-selected');
        Route::post('/news/compress-thumbnails', [AdminNewsController::class, 'compressThumbnails'])->name('news.compress-thumbnails');
        Route::resource('news', AdminNewsController::class)->except(['show']);
        Route::delete('/matches/destroy-selected', [AdminMatchController::class, 'destroySelected'])->name('matches.destroy-selected');
        Route::delete('/matches/destroy-all', [AdminMatchController::class, 'destroyAll'])->name('matches.destroy-all');
        Route::post('/matches/audit-constraints', [AdminMatchController::class, 'auditConstraints'])->name('matches.audit-constraints');
        Route::resource('matches', AdminMatchController::class)->except(['show']);
        Route::post('/matches/{match}/start', [AdminMatchController::class, 'start'])->name('matches.start');
        Route::post('/matches/{match}/halftime', [AdminMatchController::class, 'halftime'])->name('matches.halftime');
        Route::post('/matches/{match}/second-half', [AdminMatchController::class, 'secondHalf'])->name('matches.second-half');
        Route::post('/matches/{match}/finish', [AdminMatchController::class, 'finish'])->name('matches.finish');
        Route::post('/matches/{match}/events', [AdminMatchController::class, 'storeEvent'])->name('matches.events.store');
        Route::put('/matches/{match}/events/{event}', [AdminMatchController::class, 'updateEvent'])->name('matches.events.update');
        Route::delete('/matches/{match}/events/{event}', [AdminMatchController::class, 'destroyEvent'])->name('matches.events.destroy');
        Route::post('/matches/{match}/motm/adopt', [AdminMatchController::class, 'adoptMotmWinner'])->name('matches.motm.adopt');
        Route::delete('/matches/{match}/motm/votes', [AdminMatchController::class, 'resetMotmVotes'])->name('matches.motm.reset');
        Route::delete('/scorers/destroy-selected', [AdminScorerController::class, 'destroySelected'])->name('scorers.destroy-selected');
        Route::delete('/scorers/destroy-all', [AdminScorerController::class, 'destroyAll'])->name('scorers.destroy-all');
        Route::post('/scorers/compress-photos', [AdminScorerController::class, 'compressPhotos'])->name('scorers.compress-photos');
        Route::resource('scorers', AdminScorerController::class)->except(['show']);
        Route::delete('/transfers/destroy-selected', [AdminTransferController::class, 'destroySelected'])->name('transfers.destroy-selected');
        Route::delete('/transfers/destroy-all', [AdminTransferController::class, 'destroyAll'])->name('transfers.destroy-all');
        Route::resource('transfers', AdminTransferController::class)->except(['show']);
        Route::get('/standings', [AdminStandingController::class, 'edit'])->name('standings.edit');
        Route::put('/standings', [AdminStandingController::class, 'update'])->name('standings.update');
        Route::delete('/standings/reset', [AdminStandingController::class, 'reset'])->name('standings.reset');
        Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});

// Public Arabic Routes
Route::middleware('set.locale')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/category/{categorySlug}', [NewsController::class, 'category'])->name('news.category');
    Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/results', [ResultController::class, 'index'])->name('results.index');
    Route::get('/competitions/{competitionSlug}', [ResultController::class, 'competition'])->name('competitions.show');
    Route::get('/tunisia-league-round-{round}-{season}', [ResultController::class, 'round'])
        ->where([
            'round' => '[0-9]+',
            'season' => '[0-9]{4}-[0-9]{4}',
        ])
        ->name('rounds.show');
    Route::get('/rounds/{round}', function (int $round) {
        return redirect()->route('rounds.show', [
            'round' => $round,
            'season' => SiteSetting::currentSeason(),
        ], 301);
    })->whereNumber('round');
    Route::get('/tunisian-league-professional-1-standing', [ResultController::class, 'standings'])->name('standings.index');
    Route::redirect('/Tunisian-League-Professional-1-standing', '/tunisian-league-professional-1-standing', 301);
    Route::redirect('/standings', '/tunisian-league-professional-1-standing', 301);
    Route::get('/matches/{match}', [ResultController::class, 'show'])->name('matches.show');
    Route::get('/matches/{match}/events', [ResultController::class, 'events'])->name('matches.events');
    Route::post('/matches/{match}/motm-vote', [ResultController::class, 'voteMotm'])->name('matches.motm-vote');
    Route::get('/tunisian-league-professional-1-scorers/{club?}', [ScorerController::class, 'index'])->name('scorers.index');
    Route::redirect('/scorers', '/tunisian-league-professional-1-scorers', 301);
    Route::get('/tunisian-league-professional-1-transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::redirect('/transfers', '/tunisian-league-professional-1-transfers', 301);
    Route::get('/tunisian-league-professional-1-clubs', [ClubController::class, 'index'])->name('clubs.index');
    Route::redirect('/clubs', '/tunisian-league-professional-1-clubs', 301);
    Route::get('/clubs/{slug}', [ClubController::class, 'show'])->name('clubs.show');
    Route::get('/players/{member}', [PlayerController::class, 'show'])->name('players.show');
    Route::get('/about', [PageController::class, 'about'])->name('pages.about');
    Route::get('/privacy', [PageController::class, 'privacy'])->name('pages.privacy');
    Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');
    Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
});
