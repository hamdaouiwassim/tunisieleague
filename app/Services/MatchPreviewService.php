<?php

namespace App\Services;

use App\Models\Club;
use App\Models\LeagueMatch;
use App\Models\SiteSetting;

class MatchPreviewService
{
    public function __construct(private readonly StandingsService $standings)
    {
    }

    /**
     * Build pre-match comparison (league position, last 5 results, and season stats) for upcoming matches.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function forMatch(LeagueMatch $match): ?array
    {
        if ($match->status !== 'scheduled' || ! $match->homeClub || ! $match->awayClub) {
            return null;
        }

        $season = $match->season ?: SiteSetting::currentSeason();
        $table = $this->standings->getTable($season)->keyBy(fn (array $row) => $row['club']->id);

        return [
            'home' => $this->buildClubSummary($match->homeClub, $table->get($match->homeClub->id), $season),
            'away' => $this->buildClubSummary($match->awayClub, $table->get($match->awayClub->id), $season),
        ];
    }

    /**
     * Build league position, last 5 results, and season stats for a single club.
     *
     * @return array<string, mixed>|null
     */
    public function forClub(Club $club, ?string $season = null): ?array
    {
        if ($club->is_foreign) {
            return null;
        }

        $season = $season ?: SiteSetting::currentSeason();
        $table = $this->standings->getTable($season)->keyBy(fn (array $row) => $row['club']->id);

        return $this->buildClubSummary($club, $table->get($club->id), $season);
    }

    /**
     * @param  array<string, mixed>|null  $standingRow
     * @return array<string, mixed>
     */
    private function buildClubSummary(Club $club, ?array $standingRow, string $season): array
    {
        $seasonMatches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('status', 'finished')
            ->where('season', $season)
            ->where(function ($q) use ($club) {
                $q->where('home_club_id', $club->id)
                    ->orWhere('away_club_id', $club->id);
            })
            ->orderByDesc('kickoff_at')
            ->orderByDesc('id')
            ->get();

        $homeWon = 0;
        $homeDrawn = 0;
        $homeLost = 0;
        $homeGf = 0;
        $homeGa = 0;

        $awayWon = 0;
        $awayDrawn = 0;
        $awayLost = 0;
        $awayGf = 0;
        $awayGa = 0;

        $cleanSheets = 0;

        foreach ($seasonMatches as $m) {
            $isHome = (int) $m->home_club_id === (int) $club->id;
            $hs = (int) ($m->home_score ?? 0);
            $as = (int) ($m->away_score ?? 0);
            $gf = $isHome ? $hs : $as;
            $ga = $isHome ? $as : $hs;

            if ($ga === 0) {
                $cleanSheets++;
            }

            if ($isHome) {
                $homeGf += $gf;
                $homeGa += $ga;
                if ($gf > $ga) {
                    $homeWon++;
                } elseif ($gf < $ga) {
                    $homeLost++;
                } else {
                    $homeDrawn++;
                }
            } else {
                $awayGf += $gf;
                $awayGa += $ga;
                if ($gf > $ga) {
                    $awayWon++;
                } elseif ($gf < $ga) {
                    $awayLost++;
                } else {
                    $awayDrawn++;
                }
            }
        }

        $played = (int) ($standingRow['played'] ?? ($homeWon + $homeDrawn + $homeLost + $awayWon + $awayDrawn + $awayLost));
        $won = (int) ($standingRow['won'] ?? ($homeWon + $awayWon));
        $drawn = (int) ($standingRow['drawn'] ?? ($homeDrawn + $awayDrawn));
        $lost = (int) ($standingRow['lost'] ?? ($homeLost + $awayLost));
        $goalsFor = (int) ($standingRow['gf'] ?? ($homeGf + $awayGf));
        $goalsAgainst = (int) ($standingRow['ga'] ?? ($homeGa + $awayGa));
        $points = (int) ($standingRow['points'] ?? (($won * 3) + $drawn));
        $winRate = $played > 0 ? (int) round(($won / $played) * 100) : 0;

        $recentMatches = $seasonMatches->isNotEmpty()
            ? $seasonMatches->take(5)
            : LeagueMatch::query()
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
                'opponent_logo_url' => $opponent?->logoUrl(),
                'is_home' => $isHome,
            ];
        })->values()->all();

        return [
            'club_id' => $club->id,
            'name' => $club->translate('name', 'ar'),
            'short_name' => $club->short_name,
            'position' => $standingRow['position'] ?? null,
            'points' => $points,
            'played' => $played,
            'last_five' => $lastFive,
            'stats' => [
                'points' => $points,
                'played' => $played,
                'won' => $won,
                'drawn' => $drawn,
                'lost' => $lost,
                'goals_for' => $goalsFor,
                'goals_against' => $goalsAgainst,
                'goal_diff' => $goalsFor - $goalsAgainst,
                'home_won' => $homeWon,
                'home_drawn' => $homeDrawn,
                'home_lost' => $homeLost,
                'home_goals_for' => $homeGf,
                'home_goals_against' => $homeGa,
                'away_won' => $awayWon,
                'away_drawn' => $awayDrawn,
                'away_lost' => $awayLost,
                'away_goals_for' => $awayGf,
                'away_goals_against' => $awayGa,
                'clean_sheets' => $cleanSheets,
                'win_rate' => $winRate,
            ],
        ];
    }
}
