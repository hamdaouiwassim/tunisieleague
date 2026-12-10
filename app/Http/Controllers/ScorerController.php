<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\LeagueScorer;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScorerController extends Controller
{
    public function index(Request $request): View
    {
        $clubSlug = $request->string('club')->toString();
        $clubs = Club::query()->orderBy('short_name')->get();

        $scorers = LeagueScorer::query()
            ->with('club')
            ->where('season', SiteSetting::currentSeason())
            ->when($clubSlug !== '', fn ($q) => $q->whereHas('club', fn ($c) => $c->where('slug', $clubSlug)))
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->orderBy('matches_played')
            ->get();

        LeagueScorer::attachPlayerProfiles($scorers);

        return view('scorers.index', compact('scorers', 'clubs', 'clubSlug'));
    }
}
