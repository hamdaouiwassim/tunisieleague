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
            ->with('club')
            ->where('is_featured', true)
            ->latest('published_at')
            ->first()
            ?? NewsArticle::query()->with('club')->latest('published_at')->first();

        $latestNews = NewsArticle::query()
            ->with('club')
            ->where('category', '!=', 'international')
            ->when($featuredNews, fn ($q) => $q->where('id', '!=', $featuredNews->id))
            ->latest('published_at')
            ->limit(4)
            ->get();

        $internationalNews = NewsArticle::query()
            ->where('category', 'international')
            ->when($featuredNews, fn ($q) => $q->where('id', '!=', $featuredNews->id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'scheduled' THEN 1 ELSE 2 END")
            ->orderByDesc('round')
            ->orderByDesc('kickoff_at')
            ->limit(6)
            ->get();

        $standings = $standingsService->getTable()->take(8);

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->latest('announced_at')
            ->limit(4)
            ->get();

        $topScorers = LeagueScorer::query()
            ->with('club')
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->limit(5)
            ->get();

        return view('home', compact(
            'featuredNews',
            'latestNews',
            'internationalNews',
            'matches',
            'standings',
            'transfers',
            'topScorers'
        ));
    }
}
