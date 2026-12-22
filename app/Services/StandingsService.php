<?php

namespace App\Services;

use App\Models\Club;
use App\Models\LeagueMatch;
use App\Models\LeagueStanding;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;

class StandingsService
{
    /**
     * Compute the Tunisian Ligue Professionnelle 1 standings table from finished and live matches.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTable(?string $season = null): Collection
    {
        $season ??= SiteSetting::currentSeason();
        $clubs = Club::query()->domestic()->get()->keyBy('id');

        $table = $clubs->mapWithKeys(fn (Club $club) => [
            $club->id => [
                'club' => $club,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'gf' => 0,
                'ga' => 0,
                'gd' => 0,
                'points' => 0,
                'form' => [],
                'is_live' => false,
            ],
        ])->toArray();

        $matches = LeagueMatch::query()
            ->where('season', $season)
            ->ligue1()
            ->whereIn('status', ['finished', 'live'])
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->orderBy('round')
            ->orderBy('kickoff_at')
            ->get();

        foreach ($matches as $match) {
            $homeId = $match->home_club_id;
            $awayId = $match->away_club_id;

            if (! isset($table[$homeId]) || ! isset($table[$awayId])) {
                continue;
            }

            if ($match->status === 'live') {
                $table[$homeId]['is_live'] = true;
                $table[$awayId]['is_live'] = true;
            }

            $hs = (int) $match->home_score;
            $as = (int) $match->away_score;

            $table[$homeId]['played']++;
            $table[$awayId]['played']++;
            $table[$homeId]['gf'] += $hs;
            $table[$homeId]['ga'] += $as;
            $table[$awayId]['gf'] += $as;
            $table[$awayId]['ga'] += $hs;

            if ($hs > $as) {
                $table[$homeId]['won']++;
                $table[$homeId]['points'] += 3;
                $table[$homeId]['form'][] = 'W';
                $table[$awayId]['lost']++;
                $table[$awayId]['form'][] = 'L';
            } elseif ($hs < $as) {
                $table[$awayId]['won']++;
                $table[$awayId]['points'] += 3;
                $table[$awayId]['form'][] = 'W';
                $table[$homeId]['lost']++;
                $table[$homeId]['form'][] = 'L';
            } else {
                $table[$homeId]['drawn']++;
                $table[$awayId]['drawn']++;
                $table[$homeId]['points'] += 1;
                $table[$awayId]['points'] += 1;
                $table[$homeId]['form'][] = 'D';
                $table[$awayId]['form'][] = 'D';
            }
        }

        $overrides = LeagueStanding::query()
            ->where('season', $season)
            ->where('is_manual', true)
            ->get();

        foreach ($overrides as $override) {
            if (! isset($table[$override->club_id])) {
                continue;
            }
            $table[$override->club_id]['played'] = $override->played;
            $table[$override->club_id]['won'] = $override->won;
            $table[$override->club_id]['drawn'] = $override->drawn;
            $table[$override->club_id]['lost'] = $override->lost;
            $table[$override->club_id]['gf'] = $override->gf;
            $table[$override->club_id]['ga'] = $override->ga;
            $table[$override->club_id]['points'] = $override->points;
            $table[$override->club_id]['is_manual'] = true;
        }

        $rows = collect($table)
            ->map(function (array $row) {
                $row['gd'] = $row['gf'] - $row['ga'];
                $row['form'] = array_slice($row['form'], -5);

                return $row;
            });

        $sorted = $rows
            ->groupBy('points')
            ->sortKeysDesc()
            ->flatMap(fn (Collection $group) => $this->sortTiedGroup($group, $matches))
            ->values()
            ->map(function (array $row, int $index) {
                $row['position'] = $index + 1;

                return $row;
            });

        return $sorted;
    }

    /**
     * Apply FTF Article 22 tiebreakers to a group of clubs sharing equal points:
     * 1. Head-to-head points (mini-table among tied clubs, including partial mid-season fixtures)
     * 2. Head-to-head goal difference (mini-table)
     * 3. Overall goal difference
     * 4. Overall goals scored
     *
     * @param Collection<int, array<string, mixed>> $group
     * @param Collection<int, LeagueMatch> $matches
     * @return array<int, array<string, mixed>>
     */
    private function sortTiedGroup(Collection $group, Collection $matches): array
    {
        if ($group->count() <= 1) {
            return $group->values()->all();
        }

        $tiedIds = $group->map(fn (array $row) => $row['club']->id)->flip()->all();

        $h2h = [];
        foreach (array_keys($tiedIds) as $clubId) {
            $h2h[$clubId] = ['points' => 0, 'gf' => 0, 'ga' => 0, 'gd' => 0];
        }

        foreach ($matches as $match) {
            $homeId = $match->home_club_id;
            $awayId = $match->away_club_id;

            if (! isset($tiedIds[$homeId], $tiedIds[$awayId])) {
                continue;
            }

            $hs = (int) $match->home_score;
            $as = (int) $match->away_score;

            $h2h[$homeId]['gf'] += $hs;
            $h2h[$homeId]['ga'] += $as;
            $h2h[$awayId]['gf'] += $as;
            $h2h[$awayId]['ga'] += $hs;

            if ($hs > $as) {
                $h2h[$homeId]['points'] += 3;
            } elseif ($hs < $as) {
                $h2h[$awayId]['points'] += 3;
            } else {
                $h2h[$homeId]['points'] += 1;
                $h2h[$awayId]['points'] += 1;
            }
        }

        foreach ($h2h as $clubId => $stats) {
            $h2h[$clubId]['gd'] = $stats['gf'] - $stats['ga'];
        }

        return $group
            ->sort(function (array $a, array $b) use ($h2h) {
                $aId = $a['club']->id;
                $bId = $b['club']->id;

                if ($h2h[$aId]['points'] !== $h2h[$bId]['points']) {
                    return $h2h[$bId]['points'] <=> $h2h[$aId]['points'];
                }
                if ($h2h[$aId]['gd'] !== $h2h[$bId]['gd']) {
                    return $h2h[$bId]['gd'] <=> $h2h[$aId]['gd'];
                }
                if ($a['gd'] !== $b['gd']) {
                    return $b['gd'] <=> $a['gd'];
                }
                if ($a['gf'] !== $b['gf']) {
                    return $b['gf'] <=> $a['gf'];
                }

                return strcmp($a['club']->short_name, $b['club']->short_name);
            })
            ->values()
            ->all();
    }
}
