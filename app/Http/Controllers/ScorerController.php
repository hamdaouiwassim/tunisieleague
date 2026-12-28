<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\LeagueScorer;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScorerController extends Controller
{
    public function index(Request $request, ?string $club = null): View|RedirectResponse
    {
        if ($request->has('club')) {
            $queryClub = trim($request->string('club')->toString());
            if ($queryClub === '') {
                return redirect()->route('scorers.index', [], 301);
            }

            $matched = $this->findClub($queryClub);
            if ($matched) {
                return redirect()->route('scorers.index', ['club' => $matched->slug], 301);
            }

            return redirect()->route('scorers.index', [], 301);
        }

        $selectedClub = null;
        if ($club !== null && $club !== '') {
            $selectedClub = $this->findClub($club);
            abort_if(! $selectedClub, 404);

            if ($selectedClub->slug !== $club) {
                return redirect()->route('scorers.index', ['club' => $selectedClub->slug], 301);
            }
        }

        $clubSlug = $selectedClub?->slug ?? '';
        $clubs = Club::query()->domestic()->orderBy('short_name')->get();

        $scorers = LeagueScorer::query()
            ->with('club')
            ->where('season', SiteSetting::currentSeason())
            ->where('goals', '>', 0)
            ->whereHas('club', fn ($q) => $q->domestic())
            ->when($selectedClub, fn ($q) => $q->where('club_id', $selectedClub->id))
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->orderBy('matches_played')
            ->get();

        LeagueScorer::attachPlayerProfiles($scorers);

        return view('scorers.index', compact('scorers', 'clubs', 'clubSlug', 'selectedClub'));
    }

    private function findClub(string $identifier): ?Club
    {
        $normalized = mb_strtolower(trim($identifier));

        return Club::query()
            ->whereRaw('LOWER(slug) = ?', [$normalized])
            ->orWhereRaw('LOWER(short_name) = ?', [$normalized])
            ->first();
    }
}
