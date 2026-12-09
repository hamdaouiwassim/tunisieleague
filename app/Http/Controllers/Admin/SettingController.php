<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $currentSeason = SiteSetting::currentSeason();

        return view('admin.settings.edit', compact('currentSeason'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_season' => ['required', 'string', 'max:20'],
            'sync_existing' => ['nullable', 'boolean'],
        ]);

        $newSeason = trim($validated['current_season']);
        SiteSetting::setValue('current_season', $newSeason);

        if ($request->boolean('sync_existing')) {
            LeagueMatch::query()->update(['season' => $newSeason]);
            LeagueScorer::query()->update(['season' => $newSeason]);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'تم تحديث إعدادات الموسم بنجاح.');
    }
}
