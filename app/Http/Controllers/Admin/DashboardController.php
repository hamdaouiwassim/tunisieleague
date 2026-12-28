<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\LeagueStanding;
use App\Models\NewsArticle;
use App\Models\SiteSetting;
use App\Models\Transfer;
use App\Services\StandingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $stats = [
            'clubs' => Club::count(),
            'news' => NewsArticle::count(),
            'matches_total' => LeagueMatch::count(),
            'matches_live' => LeagueMatch::where('status', 'live')->count(),
            'matches_scheduled' => LeagueMatch::where('status', 'scheduled')->count(),
            'transfers_total' => Transfer::count(),
            'transfers_official' => Transfer::where('status', 'official')->count(),
        ];

        $recentNews = NewsArticle::with('club')->latest('published_at')->limit(5)->get();
        $recentMatches = LeagueMatch::with(['homeClub', 'awayClub'])->orderByDesc('kickoff_at')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentNews', 'recentMatches'));
    }

    public function recalculate(StandingsService $standingsService): RedirectResponse
    {
        $season = SiteSetting::currentSeason();

        LeagueMatch::autoFinishElapsedMatches();

        $finishedMatches = LeagueMatch::query()
            ->where('season', $season)
            ->where(fn ($q) => $q->where('competition', 'ligue_1')->orWhereNull('competition'))
            ->where('status', 'finished')
            ->get();

        $scorerTotals = [];
        foreach ($finishedMatches as $match) {
            $seenInMatch = [];
            foreach ($match->scorers ?? [] as $scorer) {
                if (! empty($scorer['own_goal'])) {
                    continue;
                }
                $playerName = is_array($scorer['player'] ?? null)
                    ? trim((string) ($scorer['player']['ar'] ?? $scorer['player']['en'] ?? ''))
                    : trim((string) ($scorer['player'] ?? ''));

                if ($playerName === '') {
                    continue;
                }

                $clubId = ($scorer['team'] ?? 'home') === 'away'
                    ? $match->away_club_id
                    : $match->home_club_id;

                $key = "{$clubId}|{$playerName}";
                if (!isset($scorerTotals[$key])) {
                    $scorerTotals[$key] = [
                        'club_id' => $clubId,
                        'player_name' => $playerName,
                        'goals' => 0,
                        'matches' => 0,
                    ];
                }
                $scorerTotals[$key]['goals']++;

                if (!isset($seenInMatch[$key])) {
                    $scorerTotals[$key]['matches']++;
                    $seenInMatch[$key] = true;
                }
            }
        }

        LeagueScorer::query()
            ->where('season', $season)
            ->update(['goals' => 0]);

        foreach ($scorerTotals as $entry) {
            $record = LeagueScorer::firstOrCreate(
                [
                    'season' => $season,
                    'club_id' => $entry['club_id'],
                    'player_name' => $entry['player_name'],
                ],
                [
                    'goals' => 0,
                    'assists' => 0,
                    'penalties' => 0,
                    'matches_played' => 0,
                ]
            );

            $record->update([
                'goals' => $entry['goals'],
                'matches_played' => max($record->matches_played, $entry['matches']),
            ]);
        }

        LeagueMatch::query()
            ->where('season', $season)
            ->where('status', 'finished')
            ->update(['scorers_synced' => true]);

        LeagueStanding::query()->where('season', $season)->delete();

        $standings = $standingsService->getTable($season);
        $leader = $standings->first()['club']?->translate('name', 'ar') ?? '—';

        return back()->with('success', "تمت إعادة احتساب الترتيب والهدافين من قاعدة البيانات (المتصدر: {$leader}).");
    }

    public function regenerateSlugs(): RedirectResponse
    {
        $counts = DB::transaction(function (): array {
            $matchesCount = 0;
            LeagueMatch::query()->orderBy('id')->each(function (LeagueMatch $match) use (&$matchesCount): void {
                $newSlug = LeagueMatch::generateSlug(
                    (int) $match->home_club_id,
                    (int) $match->away_club_id,
                    (int) ($match->round ?? 1),
                    (string) ($match->season ?: SiteSetting::currentSeason()),
                    $match->id
                );

                if ($match->slug !== $newSlug) {
                    $match->slug = $newSlug;
                    $match->saveQuietly();
                    $matchesCount++;
                }
            });

            $membersCount = 0;
            ClubMember::query()->orderBy('id')->each(function (ClubMember $member) use (&$membersCount): void {
                $newSlug = ClubMember::generateArabicSlug((string) $member->name, $member->id);

                if ($member->slug !== $newSlug) {
                    $member->slug = $newSlug;
                    $member->saveQuietly();
                    $membersCount++;
                }
            });

            $newsCount = 0;
            NewsArticle::query()->orderBy('id')->each(function (NewsArticle $article) use (&$newsCount): void {
                $title = (string) ($article->translate('title', 'ar') ?: ($article->slug ?? ''));
                $newSlug = NewsArticle::generateArabicSlug($title, $article->id);

                if ($article->slug !== $newSlug) {
                    $article->slug = $newSlug;
                    $article->saveQuietly();
                    $newsCount++;
                }
            });

            return [
                'matches' => $matchesCount,
                'members' => $membersCount,
                'news' => $newsCount,
            ];
        });

        return back()->with(
            'success',
            "تمت إعادة توليد الروابط بنجاح (المباريات: {$counts['matches']}، اللاعبون والأعضاء: {$counts['members']}، المقالات: {$counts['news']})."
        );
    }
}
