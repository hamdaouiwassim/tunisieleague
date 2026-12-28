<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\SiteSetting;
use App\Models\Transfer;
use App\Services\MatchPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(): View
    {
        $clubs = Club::query()
            ->domestic()
            ->orderByDesc('titles_count')
            ->orderBy('short_name')
            ->get();

        return view('clubs.index', compact('clubs'));
    }

    public function show(Request $request, string $slug): View|RedirectResponse|JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $club = Club::query()
            ->with(['staff', 'players', 'coachChanges'])
            ->where('slug', $slug)
            ->first();

        if (!$club && ctype_digit($slug)) {
            $club = Club::query()
                ->where('id', (int) $slug)
                ->first();

            if ($club && filled($club->slug) && $club->slug !== $slug) {
                return redirect()->route('clubs.show', ['slug' => $club->slug], 301);
            }
        }

        abort_if(!$club, 404);

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where(function ($q) use ($club) {
                $q->where('home_club_id', $club->id)
                    ->orWhere('away_club_id', $club->id);
            })
            ->orderByUpcomingFirst()
            ->paginate(6);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'html' => view('clubs.partials.match-cards', ['matches' => $matches])->render(),
                'next_page_url' => $matches->nextPageUrl(),
                'has_more' => $matches->hasMorePages(),
            ]);
        }

        $news = \App\Models\NewsArticle::query()
            ->published()
            ->where(function ($q) use ($club) {
                $q->where('club_id', $club->id)
                    ->orWhereHas('leagueMatch', function ($m) use ($club) {
                        $m->where('home_club_id', $club->id)
                            ->orWhere('away_club_id', $club->id);
                    });
            })
            ->latest('published_at')
            ->limit(4)
            ->get();

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->where(function ($q) use ($club) {
                $q->where('from_club_id', $club->id)
                    ->orWhere('to_club_id', $club->id);
            })
            ->latest('announced_at')
            ->limit(6)
            ->get();

        $clubSummary = app(MatchPreviewService::class)->forClub($club);

        $topScorers = LeagueScorer::query()
            ->where('club_id', $club->id)
            ->where('season', SiteSetting::currentSeason())
            ->where('goals', '>', 0)
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->limit(5)
            ->get();

        LeagueScorer::attachPlayerProfiles($topScorers);

        return view('clubs.show', compact('club', 'matches', 'news', 'transfers', 'clubSummary', 'topScorers'));
    }
}
