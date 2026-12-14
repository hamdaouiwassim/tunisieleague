<?php

namespace App\Http\Controllers;

use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function show(Request $request, ClubMember $member): View|RedirectResponse
    {
        abort_if($member->member_type !== 'player', 404);

        $routeParam = rawurldecode((string) $request->route()?->originalParameter('member'));
        if (filled($member->slug) && ctype_digit($routeParam) && $routeParam !== $member->slug) {
            return redirect()->route('players.show', $member, 301);
        }

        $member->load('club');
        $currentSeason = SiteSetting::currentSeason();
        $playerName = trim($member->name);

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub', 'events'])
            ->whereIn('status', ['live', 'finished'])
            ->orderByDesc('kickoff_at')
            ->get();

        $seasonStats = [
            'matches_played' => 0,
            'starts' => 0,
            'sub_appearances' => 0,
            'minutes_played' => 0,
            'goals' => 0,
            'yellow_cards' => 0,
            'red_cards' => 0,
            'motm' => 0,
        ];

        $careerStats = $seasonStats;
        $bySeason = [];
        $appearances = collect();

        foreach ($matches as $match) {
            $homeStarters = array_map('intval', $match->home_squad['starters'] ?? []);
            $awayStarters = array_map('intval', $match->away_squad['starters'] ?? []);
            $homeSubs = array_map('intval', $match->home_squad['substitutes'] ?? []);
            $awaySubs = array_map('intval', $match->away_squad['substitutes'] ?? []);

            $isHomeStarter = in_array($member->id, $homeStarters, true);
            $isAwayStarter = in_array($member->id, $awayStarters, true);
            $isStarter = $isHomeStarter || $isAwayStarter;

            $isInSubList = in_array($member->id, $homeSubs, true) || in_array($member->id, $awaySubs, true);

            $subbedIn = $match->events->contains(function ($ev) use ($playerName) {
                return $ev->event_type === 'substitution'
                    && $ev->player_name
                    && str_contains($ev->player_name, "دخول: {$playerName}");
            });

            $goalsInMatch = 0;
            foreach ($match->scorers ?? [] as $scorer) {
                $scorerName = is_array($scorer['player'] ?? null)
                    ? trim((string) ($scorer['player']['ar'] ?? $scorer['player']['en'] ?? ''))
                    : trim((string) ($scorer['player'] ?? ''));

                if ($scorerName === '') {
                    continue;
                }

                $scorerClubId = ($scorer['team'] ?? 'home') === 'away'
                    ? $match->away_club_id
                    : $match->home_club_id;

                if ($scorerName === $playerName && ($scorerClubId === $member->club_id || $isStarter || $isInSubList || $subbedIn)) {
                    $goalsInMatch++;
                }
            }

            $yellowInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'yellow_card' && trim((string) $ev->player_name) === $playerName)->count();
            $redInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'red_card' && trim((string) $ev->player_name) === $playerName)->count();
            $isMotm = trim((string) $match->man_of_the_match) === $playerName
                && ($match->man_of_the_match_club_id === null || $match->man_of_the_match_club_id === $member->club_id);

            $played = $isStarter || $subbedIn || $goalsInMatch > 0 || $yellowInMatch > 0 || $redInMatch > 0;

            if (! $played && ! $isInSubList && ! $isMotm) {
                continue;
            }

            $minutesInMatch = $member->matchMinutesPlayed($match, $isStarter, $subbedIn, $played);

            $season = $match->season ?: $currentSeason;
            if (! isset($bySeason[$season])) {
                $bySeason[$season] = [
                    'season' => $season,
                    'matches_played' => 0,
                    'starts' => 0,
                    'sub_appearances' => 0,
                    'minutes_played' => 0,
                    'goals' => 0,
                    'yellow_cards' => 0,
                    'red_cards' => 0,
                    'motm' => 0,
                ];
            }

            if ($played) {
                $careerStats['matches_played']++;
                $careerStats['minutes_played'] += $minutesInMatch;
                $bySeason[$season]['matches_played']++;
                $bySeason[$season]['minutes_played'] += $minutesInMatch;
                if ($isStarter) {
                    $careerStats['starts']++;
                    $bySeason[$season]['starts']++;
                } else {
                    $careerStats['sub_appearances']++;
                    $bySeason[$season]['sub_appearances']++;
                }
            }

            $careerStats['goals'] += $goalsInMatch;
            $careerStats['yellow_cards'] += $yellowInMatch;
            $careerStats['red_cards'] += $redInMatch;
            if ($isMotm) {
                $careerStats['motm']++;
                $bySeason[$season]['motm']++;
            }

            $bySeason[$season]['goals'] += $goalsInMatch;
            $bySeason[$season]['yellow_cards'] += $yellowInMatch;
            $bySeason[$season]['red_cards'] += $redInMatch;

            if ($season === $currentSeason) {
                if ($played) {
                    $seasonStats['matches_played']++;
                    $seasonStats['minutes_played'] += $minutesInMatch;
                    if ($isStarter) {
                        $seasonStats['starts']++;
                    } else {
                        $seasonStats['sub_appearances']++;
                    }
                }
                $seasonStats['goals'] += $goalsInMatch;
                $seasonStats['yellow_cards'] += $yellowInMatch;
                $seasonStats['red_cards'] += $redInMatch;
                if ($isMotm) {
                    $seasonStats['motm']++;
                }
            }

            if ($played) {
                $appearances->push([
                    'match' => $match,
                    'started' => $isStarter,
                    'minutes' => $minutesInMatch,
                    'goals' => $goalsInMatch,
                    'yellow_cards' => $yellowInMatch,
                    'red_cards' => $redInMatch,
                    'motm' => $isMotm,
                ]);
            }
        }

        krsort($bySeason);

        return view('players.show', [
            'player' => $member,
            'currentSeason' => $currentSeason,
            'seasonStats' => $seasonStats,
            'careerStats' => $careerStats,
            'bySeason' => collect($bySeason)->values(),
            'appearances' => $appearances->take(10),
        ]);
    }
}
