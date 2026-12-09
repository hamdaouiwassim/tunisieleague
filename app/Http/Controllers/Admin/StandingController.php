<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeagueStanding;
use App\Models\SiteSetting;
use App\Services\StandingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandingController extends Controller
{
    public function edit(StandingsService $standingsService): View
    {
        $season = SiteSetting::currentSeason();
        $standings = $standingsService->getTable($season);
        $hasManual = LeagueStanding::query()
            ->where('season', $season)
            ->where('is_manual', true)
            ->exists();

        return view('admin.standings.edit', compact('standings', 'season', 'hasManual'));
    }

    public function update(Request $request): RedirectResponse
    {
        $season = SiteSetting::currentSeason();

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.club_id' => ['required', 'exists:clubs,id'],
            'rows.*.played' => ['required', 'integer', 'min:0', 'max:200'],
            'rows.*.won' => ['required', 'integer', 'min:0', 'max:200'],
            'rows.*.drawn' => ['required', 'integer', 'min:0', 'max:200'],
            'rows.*.lost' => ['required', 'integer', 'min:0', 'max:200'],
            'rows.*.gf' => ['required', 'integer', 'min:0', 'max:500'],
            'rows.*.ga' => ['required', 'integer', 'min:0', 'max:500'],
            'rows.*.points' => ['required', 'integer', 'min:-50', 'max:500'],
        ]);

        foreach ($validated['rows'] as $row) {
            LeagueStanding::updateOrCreate(
                [
                    'season' => $season,
                    'club_id' => (int) $row['club_id'],
                ],
                [
                    'played' => (int) $row['played'],
                    'won' => (int) $row['won'],
                    'drawn' => (int) $row['drawn'],
                    'lost' => (int) $row['lost'],
                    'gf' => (int) $row['gf'],
                    'ga' => (int) $row['ga'],
                    'points' => (int) $row['points'],
                    'is_manual' => true,
                ]
            );
        }

        return redirect()->route('admin.standings.edit')->with('success', 'تم حفظ الترتيب اليدوي بنجاح.');
    }

    public function reset(): RedirectResponse
    {
        $season = SiteSetting::currentSeason();
        LeagueStanding::query()->where('season', $season)->delete();

        return redirect()->route('admin.standings.edit')->with('success', 'تمت استعادة الترتيب التلقائي من نتائج المباريات.');
    }
}
