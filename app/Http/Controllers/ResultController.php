<?php

namespace App\Http\Controllers;

use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\MatchMotmVote;
use App\Models\NewsArticle;
use App\Services\StandingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $competitionParam = $request->string('competition')->toString();
        if ($competitionParam !== '' && ! $request->filled('round') && ! $request->filled('status')) {
            if ($competitionParam === 'all') {
                return redirect()->route('results.index', [], 301);
            }
            $compKey = LeagueMatch::competitionKeyFromSlug($competitionParam);
            if ($compKey !== null) {
                $competitions = LeagueMatch::competitionsMap();

                return redirect()->route('competitions.show', ['competitionSlug' => $competitions[$compKey]['slug']], 301);
            }
        }

        if ($redirect = $this->redirectIfRedundantFilterParams($request, 'results.index')) {
            return $redirect;
        }

        return $this->renderResults($request, null);
    }

    public function competition(Request $request, string $competitionSlug): View|RedirectResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $compKey = LeagueMatch::competitionKeyFromSlug($competitionSlug);
        abort_if($compKey === null, 404);

        $competitions = LeagueMatch::competitionsMap();
        $canonicalSlug = $competitions[$compKey]['slug'];
        if ($competitionSlug !== $canonicalSlug) {
            return redirect()->route('competitions.show', ['competitionSlug' => $canonicalSlug], 301);
        }

        if ($redirect = $this->redirectIfRedundantFilterParams($request, 'competitions.show', ['competitionSlug' => $canonicalSlug])) {
            return $redirect;
        }

        return $this->renderResults($request, $compKey);
    }

    private function redirectIfRedundantFilterParams(Request $request, string $routeName, array $routeParams = []): ?RedirectResponse
    {
        $hasEmptyRound = $request->has('round') && $request->string('round')->trim()->isEmpty();
        $hasRedundantStatus = $request->has('status') && in_array($request->string('status')->trim()->toString(), ['', 'all'], true);

        if (! $hasEmptyRound && ! $hasRedundantStatus) {
            return null;
        }

        $cleanQuery = array_filter([
            'round' => $request->integer('round') ?: null,
            'status' => in_array($request->string('status')->trim()->toString(), ['live', 'finished', 'scheduled'], true)
                ? $request->string('status')->trim()->toString()
                : null,
        ]);

        return redirect()->route($routeName, array_merge($routeParams, $cleanQuery), 301);
    }

    private function renderResults(Request $request, ?string $competition): View
    {
        $round = $request->integer('round') ?: null;
        $status = $request->string('status')->toString();
        $isFiltered = $competition !== null || $round !== null || ($status !== '' && $status !== 'all');

        $rounds = LeagueMatch::query()
            ->when($competition, fn ($q) => $q->where('competition', $competition))
            ->select('round')
            ->distinct()
            ->orderByDesc('round')
            ->pluck('round');

        $matches = $isFiltered
            ? LeagueMatch::query()
                ->with(['homeClub', 'awayClub'])
                ->when($competition, fn ($q) => $q->where('competition', $competition))
                ->when($round, fn ($q) => $q->where('round', $round))
                ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByUpcomingFirst()
                ->get()
            : collect();

        $todayMatches = $isFiltered ? collect() : LeagueMatch::todayMatches();
        $currentRound = $isFiltered ? null : LeagueMatch::currentRound();
        $currentRoundMatches = $isFiltered ? collect() : LeagueMatch::currentRoundMatches($currentRound);
        $thisWeekMatches = $isFiltered ? collect() : LeagueMatch::thisWeekMatches();
        $lastRound = $isFiltered ? null : LeagueMatch::lastFinishedRound();
        $lastRoundMatches = $isFiltered ? collect() : LeagueMatch::lastRoundMatches($lastRound);
        $competitionNews = $competition !== null
            ? NewsArticle::query()
                ->published()
                ->where(function ($q) use ($competition) {
                    $q->where('competition', $competition)
                        ->orWhereHas('leagueMatch', fn ($mq) => $mq->where('competition', $competition));
                })
                ->latest('published_at')
                ->limit(6)
                ->get()
            : collect();

        return view('results.index', compact(
            'matches',
            'rounds',
            'round',
            'status',
            'competition',
            'isFiltered',
            'todayMatches',
            'currentRound',
            'currentRoundMatches',
            'thisWeekMatches',
            'lastRound',
            'lastRoundMatches',
            'competitionNews'
        ));
    }

    public function round(int $round, string $season): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $rounds = LeagueMatch::query()
            ->where('season', $season)
            ->select('round')
            ->distinct()
            ->orderBy('round')
            ->pluck('round');

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('round', $round)
            ->where('season', $season)
            ->orderByUpcomingFirst()
            ->get();

        abort_if($matches->isEmpty() && ! $rounds->contains($round), 404);

        return view('results.round', compact('round', 'season', 'matches', 'rounds'));
    }

    public function standings(StandingsService $standingsService): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $standings = $standingsService->getTable();

        return view('standings.index', compact('standings'));
    }

    public function show(Request $request, LeagueMatch $match): View|RedirectResponse
    {
        $routeParam = rawurldecode((string) $request->route()?->originalParameter('match'));
        if (filled($match->slug) && ctype_digit($routeParam) && $routeParam !== $match->slug) {
            return redirect()->route('matches.show', $match, 301);
        }

        $match->autoFinishIfElapsed();
        $match->load([
            'homeClub',
            'awayClub',
            'manOfTheMatchClub',
            'events.club',
            'newsArticles' => fn ($q) => $q->published(),
        ]);

        $memberIds = $match->squadMemberIds();
        $squadMembers = $memberIds !== []
            ? ClubMember::query()->whereIn('id', $memberIds)->get()->keyBy('id')
            : collect();

        $voterKey = (string) ($request->cookie('tl_motm_voter') ?: $request->session()->get('motm_voter_key') ?: $request->session()->getId());
        $motmVotes = $match->motmVotesSummary($voterKey);
        $preMatchComparison = app(\App\Services\MatchPreviewService::class)->forMatch($match);

        return view('results.show', compact('match', 'squadMembers', 'motmVotes', 'preMatchComparison'));
    }

    public function voteMotm(Request $request, LeagueMatch $match): RedirectResponse
    {
        if (! $match->isMotmVotingOpen()) {
            return back()->with('error', 'انتهى وقت التصويت لرجل المباراة (متاح من الدقيقة 70 ولمدة 5 دقائق بعد النهاية فقط).');
        }

        $validated = $request->validate([
            'club_member_id' => ['required', 'integer', 'exists:club_members,id'],
        ]);

        $member = ClubMember::query()->findOrFail($validated['club_member_id']);
        $participatingIds = $match->participatingPlayerIds();
        $belongsToMatch = $participatingIds !== []
            ? in_array($member->id, $participatingIds, true)
            : in_array($member->club_id, [$match->home_club_id, $match->away_club_id], true);

        if (! $belongsToMatch || $member->member_type !== 'player') {
            return back()->with('error', 'رجل المباراة يجب أن يكون من اللاعبين المشاركين في دقائق المباراة.');
        }

        $voterKey = (string) ($request->cookie('tl_motm_voter') ?: $request->session()->get('motm_voter_key') ?: $request->session()->getId());
        if ($voterKey === '') {
            $voterKey = (string) Str::uuid();
        }
        $request->session()->put('motm_voter_key', $voterKey);

        $alreadyVoted = MatchMotmVote::query()
            ->where('league_match_id', $match->id)
            ->where('device_id', $voterKey)
            ->exists();

        if ($alreadyVoted) {
            return back()->with('error', 'لقد قمت بالتصويت مسبقاً في هذه المباراة ولا يمكن تغييره.');
        }

        MatchMotmVote::query()->create([
            'league_match_id' => $match->id,
            'device_id' => $voterKey,
            'club_member_id' => $member->id,
        ]);

        return back()
            ->withCookie(cookie()->forever('tl_motm_voter', $voterKey))
            ->with('success', "تم تسجيل صوتك لـ {$member->name} كرجل المباراة.");
    }

    public function events(Request $request, LeagueMatch $match): JsonResponse|RedirectResponse
    {
        $routeParam = rawurldecode((string) $request->route()?->originalParameter('match'));
        if (filled($match->slug) && ctype_digit($routeParam) && $routeParam !== $match->slug) {
            return redirect()->route('matches.events', $match, 301);
        }

        $match->autoFinishIfElapsed();
        $match->load(['events.club']);
        $goalScores = $match->runningScoreAfterGoals();

        return response()->json([
            'status' => $match->status,
            'match_phase' => $match->match_phase,
            'period_started_at' => $match->period_started_at?->toIso8601String(),
            'first_half_added_time' => $match->first_half_added_time ?? 0,
            'added_time' => $match->added_time ?? 0,
            'auto_finish' => (bool) $match->auto_finish,
            'current_minute' => $match->currentMinute(),
            'server_now' => now()->toIso8601String(),
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'events' => $match->events->map(fn ($e) => [
                'id' => $e->id,
                'minute' => $e->displayMinute(false),
                'icon' => $e->typeIcon(),
                'label' => $e->typeLabel(),
                'club_id' => $e->club_id,
                'side' => $e->club_id
                    ? ((int) $e->club_id === (int) $match->home_club_id ? 'home' : ((int) $e->club_id === (int) $match->away_club_id ? 'away' : null))
                    : null,
                'club_name' => $e->club?->translate('name', 'ar'),
                'player_name' => $e->player_name,
                'assist_player_name' => $e->assist_player_name,
                'description' => $e->description,
                'score_after' => $goalScores[$e->id] ?? null,
            ]),
        ]);
    }
}
