<?php

namespace App\Http\Controllers;

use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Services\StandingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request, StandingsService $standingsService): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $round = $request->integer('round') ?: null;
        $status = $request->string('status')->toString();
        $isFiltered = $round !== null || ($status !== '' && $status !== 'all');

        $rounds = LeagueMatch::query()
            ->select('round')
            ->distinct()
            ->orderByDesc('round')
            ->pluck('round');

        $matches = $isFiltered
            ? LeagueMatch::query()
                ->with(['homeClub', 'awayClub'])
                ->when($round, fn ($q) => $q->where('round', $round))
                ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByDesc('kickoff_at')
                ->get()
            : collect();

        $todayMatches = $isFiltered ? collect() : LeagueMatch::todayMatches();
        $currentRound = $isFiltered ? null : LeagueMatch::currentRound();
        $currentRoundMatches = $isFiltered ? collect() : LeagueMatch::currentRoundMatches($currentRound);
        $thisWeekMatches = $isFiltered ? collect() : LeagueMatch::thisWeekMatches();
        $lastRound = $isFiltered ? null : LeagueMatch::lastFinishedRound();
        $lastRoundMatches = $isFiltered ? collect() : LeagueMatch::lastRoundMatches($lastRound);

        $standings = $standingsService->getTable();

        return view('results.index', compact(
            'matches',
            'rounds',
            'round',
            'status',
            'isFiltered',
            'todayMatches',
            'currentRound',
            'currentRoundMatches',
            'thisWeekMatches',
            'lastRound',
            'lastRoundMatches',
            'standings'
        ));
    }

    public function show(Request $request, LeagueMatch $match): View|RedirectResponse
    {
        $routeParam = rawurldecode((string) $request->route()?->originalParameter('match'));
        if (filled($match->slug) && ctype_digit($routeParam) && $routeParam !== $match->slug) {
            return redirect()->route('matches.show', $match, 301);
        }

        $match->autoFinishIfElapsed();
        $match->load([
            'homeClub',
            'awayClub',
            'manOfTheMatchClub',
            'events.club',
            'newsArticles' => fn ($q) => $q->published(),
        ]);

        $memberIds = $match->squadMemberIds();
        $squadMembers = $memberIds !== []
            ? ClubMember::query()->whereIn('id', $memberIds)->get()->keyBy('id')
            : collect();

        return view('results.show', compact('match', 'squadMembers'));
    }

    public function events(Request $request, LeagueMatch $match): JsonResponse|RedirectResponse
    {
        $routeParam = rawurldecode((string) $request->route()?->originalParameter('match'));
        if (filled($match->slug) && ctype_digit($routeParam) && $routeParam !== $match->slug) {
            return redirect()->route('matches.events', $match, 301);
        }

        $match->autoFinishIfElapsed();
        $match->load(['events.club']);

        return response()->json([
            'status' => $match->status,
            'match_phase' => $match->match_phase,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'events' => $match->events->map(fn ($e) => [
                'id' => $e->id,
                'minute' => $e->displayMinute(false),
                'icon' => $e->typeIcon(),
                'label' => $e->typeLabel(),
                'club_name' => $e->club?->translate('name', 'ar'),
                'player_name' => $e->player_name,
                'description' => $e->description,
            ]),
        ]);
    }
}
