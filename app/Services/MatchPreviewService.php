<?php

namespace App\Services;

use App\Models\Club;
use App\Models\LeagueMatch;

class MatchPreviewService
{
    public function __construct(private readonly StandingsService $standings)
    {
    }

    /**
     * Build pre-match comparison (league position & last 5 results) for upcoming matches.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function forMatch(LeagueMatch $match): ?array
    {
        if ($match->status !== 'scheduled' || ! $match->homeClub || ! $match->awayClub) {
            return null;
        }

        $table = $this->standings->getTable()->keyBy(fn (array $row) => $row['club']->id);

        return [
            'home' => $this->buildClubSummary($match->homeClub, $table->get($match->homeClub->id)),
            'away' => $this->buildClubSummary($match->awayClub, $table->get($match->awayClub->id)),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $standingRow
     * @return array<string, mixed>
     */
    private function buildClubSummary(Club $club, ?array $standingRow): array
    {
        $recentMatches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('status', 'finished')
            ->where(function ($q) use ($club) {
                $q->where('home_club_id', $club->id)
                    ->orWhere('away_club_id', $club->id);
            })
            ->orderByDesc('kickoff_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $lastFive = $recentMatches->map(function (LeagueMatch $m) use ($club) {
            $isHome = (int) $m->home_club_id === (int) $club->id;
            $homeScore = (int) ($m->home_score ?? 0);
            $awayScore = (int) ($m->away_score ?? 0);
            $clubScore = $isHome ? $homeScore : $awayScore;
            $oppScore = $isHome ? $awayScore : $homeScore;
            $opponent = $isHome ? $m->awayClub : $m->homeClub;

            if ($clubScore > $oppScore) {
                $result = 'W';
                $resultAr = 'ف';
            } elseif ($clubScore < $oppScore) {
                $result = 'L';
                $resultAr = 'خ';
            } else {
                $result = 'D';
                $resultAr = 'ت';
            }

            return [
                'slug' => $m->slug,
                'result' => $result,
                'result_ar' => $resultAr,
                'score' => "{$homeScore} - {$awayScore}",
                'club_score' => $clubScore,
                'opponent_score' => $oppScore,
                'opponent_name' => $opponent?->translate('name', 'ar') ?? '',
                'opponent_short' => $opponent?->short_name ?? '',
                'is_home' => $isHome,
            ];
        })->values()->all();

        return [
            'club_id' => $club->id,
            'name' => $club->translate('name', 'ar'),
            'short_name' => $club->short_name,
            'position' => $standingRow['position'] ?? null,
            'points' => $standingRow['points'] ?? null,
            'played' => $standingRow['played'] ?? null,
            'last_five' => $lastFive,
        ];
    }
}
