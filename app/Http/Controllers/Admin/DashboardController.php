<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\LeagueMatch;
use App\Models\NewsArticle;
use App\Models\Transfer;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'clubs' => Club::count(),
            'news' => NewsArticle::count(),
            'matches_total' => LeagueMatch::count(),
            'matches_live' => LeagueMatch::where('status', 'live')->count(),
            'matches_scheduled' => LeagueMatch::where('status', 'scheduled')->count(),
            'transfers_total' => Transfer::count(),
            'transfers_official' => Transfer::where('status', 'official')->count(),
        ];

        $recentNews = NewsArticle::with('club')->latest('published_at')->limit(5)->get();
        $recentMatches = LeagueMatch::with(['homeClub', 'awayClub'])->orderByDesc('round')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentNews', 'recentMatches'));
    }
}
