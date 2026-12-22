<?php

namespace App\Http\Controllers;

use App\Models\ClubMember;
use App\Models\SiteSetting;
use App\Services\PlayerStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function __construct(private readonly PlayerStatsService $playerStats)
    {
    }

    public function show(Request $request, ClubMember $member): View|RedirectResponse
    {
        abort_if($member->member_type !== 'player', 404);

        $routeParam = rawurldecode((string) $request->route()?->originalParameter('member'));
        if (filled($member->slug) && ctype_digit($routeParam) && $routeParam !== $member->slug) {
            return redirect()->route('players.show', $member, 301);
        }

        $member->load([
            'club',
            'newsArticles' => fn ($q) => $q->published()->limit(6),
        ]);
        $currentSeason = SiteSetting::currentSeason();
        $stats = $this->playerStats->forPlayer($member, $currentSeason);

        return view('players.show', [
            'player' => $member,
            'currentSeason' => $currentSeason,
            'seasonStats' => $stats['season_stats'],
            'careerStats' => $stats['career_stats'],
            'bySeason' => $stats['by_season'],
            'appearances' => $stats['appearances']->take(15),
            'competitionTabs' => $stats['competition_tabs'],
        ]);
    }
}
