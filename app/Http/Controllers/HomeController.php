<?php

namespace App\Http\Controllers;

use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\NewsArticle;
use App\Models\Transfer;
use App\Services\StandingsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(StandingsService $standingsService): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $featuredNews = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('is_featured', true)
            ->latest('published_at')
            ->first()
            ?? NewsArticle::query()->published()->with('club')->latest('published_at')->first();

        $latestNews = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('category', '!=', 'international')
            ->when($featuredNews, fn ($q) => $q->where('id', '!=', $featuredNews->id))
            ->latest('published_at')
            ->limit(4)
            ->get();

        $internationalNews = NewsArticle::query()
            ->published()
            ->where('category', 'international')
            ->when($featuredNews, fn ($q) => $q->where('id', '!=', $featuredNews->id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $todayMatches = LeagueMatch::todayMatches();
        $currentRound = LeagueMatch::currentRound();
        $currentRoundMatches = LeagueMatch::currentRoundMatches($currentRound);
        $thisWeekMatches = LeagueMatch::thisWeekMatches();
        $lastRound = LeagueMatch::lastFinishedRound();
        $lastRoundMatches = LeagueMatch::lastRoundMatches($lastRound);

        $standings = $standingsService->getTable()->take(8);

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->latest('announced_at')
            ->limit(4)
            ->get();

        $topScorers = LeagueScorer::query()
            ->with('club')
            ->where('goals', '>', 0)
            ->whereHas('club', fn ($q) => $q->domestic())
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->limit(5)
            ->get();

        LeagueScorer::attachPlayerProfiles($topScorers);

        return view('home', compact(
            'featuredNews',
            'latestNews',
            'internationalNews',
            'todayMatches',
            'currentRound',
            'currentRoundMatches',
            'thisWeekMatches',
            'lastRound',
            'lastRoundMatches',
            'standings',
            'transfers',
            'topScorers'
        ));
    }
}
