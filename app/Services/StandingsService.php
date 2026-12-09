<?php

namespace App\Services;

use App\Models\Club;
use App\Models\LeagueMatch;
use App\Models\LeagueStanding;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StandingsService
{
    /**
     * Compute the Tunisian Ligue Professionnelle 1 standings table from finished matches.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTable(?string $season = null): Collection
    {
        $season ??= SiteSetting::currentSeason();
        $clubs = Club::query()->get()->keyBy('id');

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
            ],
        ])->toArray();

        $matches = LeagueMatch::query()
            ->where('season', $season)
            ->where('status', 'finished')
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

        if (Schema::hasTable('league_standings')) {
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
        }

        return collect($table)
            ->map(function (array $row) {
                $row['gd'] = $row['gf'] - $row['ga'];
                $row['form'] = array_slice($row['form'], -5);
                return $row;
            })
            ->sort(function (array $a, array $b) {
                if ($a['points'] !== $b['points']) {
                    return $b['points'] <=> $a['points'];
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
            ->map(function (array $row, int $index) {
                $row['position'] = $index + 1;
                return $row;
            });
    }
}
