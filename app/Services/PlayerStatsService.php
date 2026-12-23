<?php

namespace App\Services;

use App\Models\ClubMember;
use App\Models\LeagueMatch;
use Illuminate\Support\Collection;

class PlayerStatsService
{
    public function forPlayer(ClubMember $member, string $currentSeason): array
    {
        $playerName = trim($member->name);
        $catalog = LeagueMatch::competitionsMap();

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub', 'events'])
            ->whereIn('status', ['live', 'finished'])
            ->orderByDesc('kickoff_at')
            ->get();

        $clubCompetitionKeys = [];
        if ($member->club_id) {
            $clubCompetitionKeys = LeagueMatch::query()
                ->where(function ($q) use ($member) {
                    $q->where('home_club_id', $member->club_id)
                        ->orWhere('away_club_id', $member->club_id);
                })
                ->pluck('competition')
                ->map(fn ($c) => $c ?: 'ligue_1')
                ->unique()
                ->values()
                ->all();
        }

        $allBucket = $this->emptyBucket();
        $byCompetition = [];

        foreach ($matches as $match) {
            $homeStarters = array_map('intval', $match->home_squad['starters'] ?? []);
            $awayStarters = array_map('intval', $match->away_squad['starters'] ?? []);
            $homeSubs = array_map('intval', $match->home_squad['substitutes'] ?? []);
            $awaySubs = array_map('intval', $match->away_squad['substitutes'] ?? []);

            $isStarter = in_array($member->id, $homeStarters, true) || in_array($member->id, $awayStarters, true);
            $isInSubList = in_array($member->id, $homeSubs, true) || in_array($member->id, $awaySubs, true);

            $subbedIn = $match->events->contains(function ($ev) use ($playerName) {
                return $ev->event_type === 'substitution'
                    && $ev->player_name
                    && str_contains($ev->player_name, "دخول: {$playerName}");
            });

            $goalsInMatch = 0;
            foreach ($match->scorers ?? [] as $scorer) {
                if (! empty($scorer['own_goal'])) {
                    continue;
                }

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

            $assistsInMatch = $match->events->filter(function ($ev) use ($playerName, $member, $isStarter, $isInSubList, $subbedIn) {
                return $ev->event_type === 'goal'
                    && trim((string) $ev->assist_player_name) === $playerName
                    && ($ev->club_id === null || $ev->club_id === $member->club_id || $isStarter || $isInSubList || $subbedIn);
            })->count();

            if ($assistsInMatch === 0) {
                foreach ($match->scorers ?? [] as $scorer) {
                    $assistName = trim((string) ($scorer['assist'] ?? ''));
                    if ($assistName === '') {
                        continue;
                    }
                    $scorerClubId = ($scorer['team'] ?? 'home') === 'away'
                        ? $match->away_club_id
                        : $match->home_club_id;
                    if ($assistName === $playerName && ($scorerClubId === $member->club_id || $isStarter || $isInSubList || $subbedIn)) {
                        $assistsInMatch++;
                    }
                }
            }

            $yellowInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'yellow_card' && trim((string) $ev->player_name) === $playerName)->count();
            $redInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'red_card' && trim((string) $ev->player_name) === $playerName)->count();
            $isMotm = trim((string) $match->man_of_the_match) === $playerName
                && ($match->man_of_the_match_club_id === null || $match->man_of_the_match_club_id === $member->club_id);

            $played = $isStarter || $subbedIn || $goalsInMatch > 0 || $assistsInMatch > 0 || $yellowInMatch > 0 || $redInMatch > 0;

            if (! $played && ! $isInSubList && ! $isMotm) {
                continue;
            }

            $compKey = $match->competition ?: 'ligue_1';
            if (! in_array($compKey, $clubCompetitionKeys, true)) {
                $clubCompetitionKeys[] = $compKey;
            }

            $minutesInMatch = $member->matchMinutesPlayed($match, $isStarter, $subbedIn, $played);
            $season = $match->season ?: $currentSeason;

            $this->accumulate($allBucket, $match, $season, $currentSeason, $played, $isStarter, $minutesInMatch, $goalsInMatch, $assistsInMatch, $yellowInMatch, $redInMatch, $isMotm);

            if (! isset($byCompetition[$compKey])) {
                $byCompetition[$compKey] = $this->emptyBucket();
            }
            $this->accumulate($byCompetition[$compKey], $match, $season, $currentSeason, $played, $isStarter, $minutesInMatch, $goalsInMatch, $assistsInMatch, $yellowInMatch, $redInMatch, $isMotm);
        }

        krsort($allBucket['by_season']);

        // Build competition tabs only if the player's club participates in >1 competition or any non-ligue_1 competition.
        $nonLigue1 = array_filter($clubCompetitionKeys, fn (string $k) => $k !== 'ligue_1');
        $showCompetitionTabs = count($clubCompetitionKeys) > 1 || count($nonLigue1) > 0;

        $competitionTabs = [];
        if ($showCompetitionTabs) {
            $competitionTabs[] = [
                'key' => 'all',
                'label' => 'كل المسابقات',
                'short_label' => 'كل المسابقات',
                'season_stats' => $allBucket['season_stats'],
                'career_stats' => $allBucket['career_stats'],
                'by_season' => collect($allBucket['by_season']),
                'appearances' => $allBucket['appearances'],
            ];

            // Order by catalog order, then any remaining keys.
            $orderedKeys = array_values(array_unique(array_merge(
                array_values(array_intersect(array_keys($catalog), $clubCompetitionKeys)),
                $clubCompetitionKeys
            )));

            foreach ($orderedKeys as $compKey) {
                $bucket = $byCompetition[$compKey] ?? $this->emptyBucket();
                krsort($bucket['by_season']);
                $meta = $catalog[$compKey] ?? null;

                $competitionTabs[] = [
                    'key' => $compKey,
                    'label' => $meta['label'] ?? $compKey,
                    'short_label' => $meta['short'] ?? $meta['label'] ?? $compKey,
                    'season_stats' => $bucket['season_stats'],
                    'career_stats' => $bucket['career_stats'],
                    'by_season' => collect($bucket['by_season']),
                    'appearances' => $bucket['appearances'],
                ];
            }
        }

        return [
            'season_stats' => $allBucket['season_stats'],
            'career_stats' => $allBucket['career_stats'],
            'by_season' => collect($allBucket['by_season']),
            'appearances' => $allBucket['appearances'],
            'competition_tabs' => $competitionTabs,
        ];
    }

    private function emptyBucket(): array
    {
        $zero = [
            'matches_played' => 0,
            'starts' => 0,
            'sub_appearances' => 0,
            'minutes_played' => 0,
            'goals' => 0,
            'assists' => 0,
            'yellow_cards' => 0,
            'red_cards' => 0,
            'motm' => 0,
        ];

        return [
            'season_stats' => $zero,
            'career_stats' => $zero,
            'by_season' => [],
            'appearances' => collect(),
        ];
    }

    private function accumulate(
        array &$bucket,
        LeagueMatch $match,
        string $season,
        string $currentSeason,
        bool $played,
        bool $isStarter,
        int $minutesInMatch,
        int $goalsInMatch,
        int $assistsInMatch,
        int $yellowInMatch,
        int $redInMatch,
        bool $isMotm
    ): void {
        if (! isset($bucket['by_season'][$season])) {
            $bucket['by_season'][$season] = [
                'season' => $season,
                'matches_played' => 0,
                'starts' => 0,
                'sub_appearances' => 0,
                'minutes_played' => 0,
                'goals' => 0,
                'assists' => 0,
                'yellow_cards' => 0,
                'red_cards' => 0,
                'motm' => 0,
            ];
        }

        if ($played) {
            $bucket['career_stats']['matches_played']++;
            $bucket['career_stats']['minutes_played'] += $minutesInMatch;
            $bucket['by_season'][$season]['matches_played']++;
            $bucket['by_season'][$season]['minutes_played'] += $minutesInMatch;
            if ($isStarter) {
                $bucket['career_stats']['starts']++;
                $bucket['by_season'][$season]['starts']++;
            } else {
                $bucket['career_stats']['sub_appearances']++;
                $bucket['by_season'][$season]['sub_appearances']++;
            }
        }

        $bucket['career_stats']['goals'] += $goalsInMatch;
        $bucket['career_stats']['assists'] += $assistsInMatch;
        $bucket['career_stats']['yellow_cards'] += $yellowInMatch;
        $bucket['career_stats']['red_cards'] += $redInMatch;
        if ($isMotm) {
            $bucket['career_stats']['motm']++;
            $bucket['by_season'][$season]['motm']++;
        }

        $bucket['by_season'][$season]['goals'] += $goalsInMatch;
        $bucket['by_season'][$season]['assists'] += $assistsInMatch;
        $bucket['by_season'][$season]['yellow_cards'] += $yellowInMatch;
        $bucket['by_season'][$season]['red_cards'] += $redInMatch;

        if ($season === $currentSeason) {
            if ($played) {
                $bucket['season_stats']['matches_played']++;
                $bucket['season_stats']['minutes_played'] += $minutesInMatch;
                if ($isStarter) {
                    $bucket['season_stats']['starts']++;
                } else {
                    $bucket['season_stats']['sub_appearances']++;
                }
            }
            $bucket['season_stats']['goals'] += $goalsInMatch;
            $bucket['season_stats']['assists'] += $assistsInMatch;
            $bucket['season_stats']['yellow_cards'] += $yellowInMatch;
            $bucket['season_stats']['red_cards'] += $redInMatch;
            if ($isMotm) {
                $bucket['season_stats']['motm']++;
            }
        }

        if ($played) {
            $bucket['appearances']->push([
                'match' => $match,
                'started' => $isStarter,
                'minutes' => $minutesInMatch,
                'goals' => $goalsInMatch,
                'assists' => $assistsInMatch,
                'yellow_cards' => $yellowInMatch,
                'red_cards' => $redInMatch,
                'motm' => $isMotm,
            ]);
        }
    }
}
