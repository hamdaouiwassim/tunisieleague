<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\MatchEvent;
use App\Models\MatchMotmVote;
use App\Models\NewsArticle;
use App\Models\SiteSetting;
use App\Models\Transfer;
use App\Services\StandingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeagueApiController extends Controller
{
    public function home(StandingsService $standingsService): JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $featured = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('is_featured', true)
            ->latest('published_at')
            ->first()
            ?? NewsArticle::query()->published()->with('club')->latest('published_at')->first();

        $latestNews = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('category', '!=', 'international')
            ->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))
            ->latest('published_at')
            ->limit(4)
            ->get();

        $internationalNews = NewsArticle::query()
            ->published()
            ->where('category', 'international')
            ->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $currentRound = LeagueMatch::currentRound();
        $lastRound = LeagueMatch::lastFinishedRound();

        $topScorers = LeagueScorer::query()
            ->with('club')
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->limit(5)
            ->get();
        LeagueScorer::attachPlayerProfiles($topScorers);

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->latest('announced_at')
            ->limit(4)
            ->get();

        return response()->json([
            'season' => SiteSetting::currentSeason(),
            'featured_news' => $featured ? $this->serializeArticle($featured) : null,
            'latest_news' => $latestNews->map(fn (NewsArticle $a) => $this->serializeArticle($a))->values(),
            'international_news' => $internationalNews->map(fn (NewsArticle $a) => $this->serializeArticle($a))->values(),
            'today_matches' => LeagueMatch::todayMatches()->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'current_round' => $currentRound,
            'current_round_matches' => LeagueMatch::currentRoundMatches($currentRound)->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'this_week_matches' => LeagueMatch::thisWeekMatches()->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'last_round' => $lastRound,
            'last_round_matches' => LeagueMatch::lastRoundMatches($lastRound)->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'standings_preview' => $standingsService->getTable()->take(8)->map(fn (array $row) => $this->serializeStandingRow($row))->values(),
            'top_scorers' => $topScorers->map(fn (LeagueScorer $s) => $this->serializeScorer($s))->values(),
            'transfers' => $transfers->map(fn (Transfer $t) => $this->serializeTransfer($t))->values(),
        ]);
    }

    public function newsIndex(Request $request): JsonResponse
    {
        $category = $request->string('category')->toString();
        $search = trim($request->string('q')->toString());

        $paginator = NewsArticle::query()
            ->published()
            ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
            ->when($category && $category !== 'all', fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(12);

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (NewsArticle $a) => $this->serializeArticle($a))->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function newsShow(string $slug): JsonResponse
    {
        $article = NewsArticle::query()
            ->published()
            ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
            ->where('slug', $slug)
            ->first();

        if (! $article && ctype_digit($slug)) {
            $article = NewsArticle::query()
                ->published()
                ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
                ->where('id', (int) $slug)
                ->first();
        }

        abort_if(! $article, 404);

        $related = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return response()->json([
            'article' => $this->serializeArticle($article, includeBody: true),
            'related' => $related->map(fn (NewsArticle $a) => $this->serializeArticle($a))->values(),
        ]);
    }

    public function results(Request $request): JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $round = $request->integer('round') ?: null;
        $status = $request->string('status')->toString();
        $isFiltered = $round !== null || ($status !== '' && $status !== 'all');

        $rounds = LeagueMatch::query()
            ->select('round')
            ->distinct()
            ->orderByDesc('round')
            ->pluck('round')
            ->values();

        $matches = $isFiltered
            ? LeagueMatch::query()
                ->with(['homeClub', 'awayClub'])
                ->when($round, fn ($q) => $q->where('round', $round))
                ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByUpcomingFirst()
                ->get()
            : collect();

        $currentRound = $isFiltered ? null : LeagueMatch::currentRound();
        $lastRound = $isFiltered ? null : LeagueMatch::lastFinishedRound();

        return response()->json([
            'season' => SiteSetting::currentSeason(),
            'rounds' => $rounds,
            'is_filtered' => $isFiltered,
            'matches' => $matches->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'today_matches' => $isFiltered ? [] : LeagueMatch::todayMatches()->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'current_round' => $currentRound,
            'current_round_matches' => $isFiltered ? [] : LeagueMatch::currentRoundMatches($currentRound)->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'this_week_matches' => $isFiltered ? [] : LeagueMatch::thisWeekMatches()->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'last_round' => $lastRound,
            'last_round_matches' => $isFiltered ? [] : LeagueMatch::lastRoundMatches($lastRound)->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
        ]);
    }

    public function round(int $round, ?string $season = null): JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();
        $season ??= SiteSetting::currentSeason();

        $rounds = LeagueMatch::query()
            ->where('season', $season)
            ->select('round')
            ->distinct()
            ->orderBy('round')
            ->pluck('round')
            ->values();

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('round', $round)
            ->where('season', $season)
            ->orderByUpcomingFirst()
            ->get();

        abort_if($matches->isEmpty() && ! $rounds->contains($round), 404);

        return response()->json([
            'round' => $round,
            'season' => $season,
            'rounds' => $rounds,
            'matches' => $matches->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
        ]);
    }

    public function matchShow(Request $request, LeagueMatch $match): JsonResponse
    {
        $match->autoFinishIfElapsed();
        $match->load([
            'homeClub',
            'awayClub',
            'manOfTheMatchClub',
            'events.club',
        ]);

        $memberIds = $match->squadMemberIds();
        $squadMembers = $memberIds !== []
            ? ClubMember::query()->whereIn('id', $memberIds)->get()->keyBy('id')
            : collect();

        $mapSquad = function (?array $squad) use ($squadMembers): array {
            $mapIds = function (array $ids) use ($squadMembers): array {
                return collect($ids)
                    ->map(fn ($id) => $squadMembers->get((int) $id))
                    ->filter()
                    ->map(fn (ClubMember $m) => [
                        'id' => $m->id,
                        'slug' => $m->slug,
                        'name' => $m->name,
                        'role' => $m->role,
                        'squad_number' => $m->squad_number,
                        'photo_url' => $m->photoUrl(),
                    ])
                    ->values()
                    ->all();
            };

            return [
                'formation' => $squad['formation'] ?? null,
                'captain_id' => isset($squad['captain_id']) ? (int) $squad['captain_id'] : null,
                'starters' => $mapIds(array_map('intval', $squad['starters'] ?? [])),
                'substitutes' => $mapIds(array_map('intval', $squad['substitutes'] ?? [])),
            ];
        };

        return response()->json([
            'match' => array_merge($this->serializeMatch($match), [
                'stats' => $match->stats,
                'man_of_the_match' => $match->man_of_the_match,
                'home_squad' => $mapSquad($match->home_squad),
                'away_squad' => $mapSquad($match->away_squad),
                'events' => $match->events->map(fn ($e) => [
                    'id' => $e->id,
                    'minute' => $e->displayMinute(false),
                    'event_type' => $e->event_type,
                    'icon' => $e->typeIcon(),
                    'label' => $e->typeLabel(),
                    'club_name' => $e->club?->translate('name', 'ar'),
                    'player_name' => $e->player_name,
                    'description' => $e->description,
                ])->values(),
                'motm_votes' => $this->buildMotmVotesPayload($match, $request->string('device_id')->toString()),
            ]),
        ]);
    }

    public function voteMotm(Request $request, LeagueMatch $match): JsonResponse
    {
        abort_if(! $this->isMotmVotingOpen($match), 422, 'انتهى وقت التصويت لرجل المباراة (متاح أثناء المباراة ولمدة 5 دقائق بعد نهايتها فقط).');

        $validated = $request->validate([
            'club_member_id' => ['required', 'integer', 'exists:club_members,id'],
            'device_id' => ['required', 'string', 'max:100'],
        ]);

        $member = ClubMember::query()->findOrFail($validated['club_member_id']);
        $squadIds = $match->squadMemberIds();
        $belongsToMatch = in_array($member->club_id, [$match->home_club_id, $match->away_club_id], true)
            || in_array($member->id, $squadIds, true);

        abort_if(! $belongsToMatch || $member->member_type !== 'player', 422, 'اللاعب غير مرتبط بهذه المباراة.');

        $existingVote = MatchMotmVote::query()
            ->where('league_match_id', $match->id)
            ->where('device_id', $validated['device_id'])
            ->first();

        if ($existingVote) {
            $match->load(['homeClub', 'awayClub']);

            return response()->json([
                'message' => 'لقد قمت بالتصويت مسبقاً في هذه المباراة ولا يمكن تغييره.',
                'motm_votes' => $this->buildMotmVotesPayload($match, $validated['device_id']),
            ], 409);
        }

        MatchMotmVote::query()->create([
            'league_match_id' => $match->id,
            'device_id' => $validated['device_id'],
            'club_member_id' => $member->id,
        ]);

        $match->load(['homeClub', 'awayClub']);

        return response()->json([
            'motm_votes' => $this->buildMotmVotesPayload($match, $validated['device_id']),
        ]);
    }

    private function buildMotmVotesPayload(LeagueMatch $match, string $deviceId = ''): array
    {
        $squadIds = $match->squadMemberIds();
        $candidatesQuery = ClubMember::query()
            ->with('club')
            ->where('member_type', 'player');

        if ($squadIds !== []) {
            $candidatesQuery->whereIn('id', $squadIds);
        } else {
            $candidatesQuery->whereIn('club_id', [$match->home_club_id, $match->away_club_id]);
        }

        $candidates = $candidatesQuery->orderBy('club_id')->orderBy('sort_order')->get();

        $counts = MatchMotmVote::query()
            ->where('league_match_id', $match->id)
            ->selectRaw('club_member_id, COUNT(*) as total')
            ->groupBy('club_member_id')
            ->pluck('total', 'club_member_id');

        $totalVotes = (int) $counts->sum();

        $userVoteMemberId = $deviceId !== ''
            ? MatchMotmVote::query()
                ->where('league_match_id', $match->id)
                ->where('device_id', $deviceId)
                ->value('club_member_id')
            : null;

        return [
            'voting_open' => $this->isMotmVotingOpen($match),
            'total_votes' => $totalVotes,
            'user_vote_member_id' => $userVoteMemberId ? (int) $userVoteMemberId : null,
            'candidates' => $candidates->map(function (ClubMember $m) use ($counts, $totalVotes) {
                $votes = (int) ($counts[$m->id] ?? 0);

                return [
                    'id' => $m->id,
                    'slug' => $m->slug,
                    'name' => $m->name,
                    'squad_number' => $m->squad_number,
                    'photo_url' => $m->photoUrl(),
                    'club_name' => $m->club?->translate('name', 'ar'),
                    'votes' => $votes,
                    'percentage' => $totalVotes > 0 ? (int) round(($votes / $totalVotes) * 100) : 0,
                ];
            })->sortByDesc('votes')->values()->all(),
        ];
    }

    private function isMotmVotingOpen(LeagueMatch $match): bool
    {
        if ($match->status === 'live') {
            return $match->currentMinute() >= 70;
        }

        if ($match->status === 'finished' && $match->updated_at !== null) {
            return now()->lessThanOrEqualTo($match->updated_at->copy()->addMinutes(5));
        }

        return false;
    }

    public function standings(StandingsService $standingsService): JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        return response()->json([
            'season' => SiteSetting::currentSeason(),
            'standings' => $standingsService->getTable()->map(fn (array $row) => $this->serializeStandingRow($row))->values(),
        ]);
    }

    public function scorers(): JsonResponse
    {
        $scorers = LeagueScorer::query()
            ->with('club')
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->get();

        LeagueScorer::attachPlayerProfiles($scorers);

        return response()->json([
            'season' => SiteSetting::currentSeason(),
            'scorers' => $scorers->map(fn (LeagueScorer $s) => $this->serializeScorer($s))->values(),
        ]);
    }

    public function transfers(Request $request): JsonResponse
    {
        $status = $request->string('status')->toString();

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('announced_at')
            ->get();

        return response()->json([
            'transfers' => $transfers->map(fn (Transfer $t) => $this->serializeTransfer($t))->values(),
        ]);
    }

    public function clubsIndex(): JsonResponse
    {
        $clubs = Club::query()
            ->orderByDesc('titles_count')
            ->orderBy('short_name')
            ->get();

        return response()->json([
            'clubs' => $clubs->map(fn (Club $c) => $this->serializeClub($c))->values(),
        ]);
    }

    public function clubsShow(string $slug): JsonResponse
    {
        LeagueMatch::autoFinishElapsedMatches();

        $club = Club::query()
            ->with(['staff', 'players'])
            ->where('slug', $slug)
            ->first();

        if (! $club && ctype_digit($slug)) {
            $club = Club::query()->with(['staff', 'players'])->where('id', (int) $slug)->first();
        }

        abort_if(! $club, 404);

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where(function ($q) use ($club) {
                $q->where('home_club_id', $club->id)
                    ->orWhere('away_club_id', $club->id);
            })
            ->orderByUpcomingFirst()
            ->paginate(6);

        $news = NewsArticle::query()
            ->published()
            ->where(function ($q) use ($club) {
                $q->where('club_id', $club->id)
                    ->orWhereHas('leagueMatch', function ($m) use ($club) {
                        $m->where('home_club_id', $club->id)
                            ->orWhere('away_club_id', $club->id);
                    });
            })
            ->latest('published_at')
            ->limit(4)
            ->get();

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->where(function ($q) use ($club) {
                $q->where('from_club_id', $club->id)
                    ->orWhere('to_club_id', $club->id);
            })
            ->latest('announced_at')
            ->limit(6)
            ->get();

        return response()->json([
            'club' => array_merge($this->serializeClub($club), [
                'staff' => $club->staff->map(fn (ClubMember $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'role' => $m->role,
                    'photo_url' => $m->photoUrl(),
                ])->values(),
                'players' => $club->players->map(fn (ClubMember $m) => [
                    'id' => $m->id,
                    'slug' => $m->slug,
                    'name' => $m->name,
                    'role' => $m->role,
                    'squad_number' => $m->squad_number,
                    'nationality' => $m->nationality,
                    'photo_url' => $m->photoUrl(),
                ])->values(),
            ]),
            'matches' => $matches->getCollection()->map(fn (LeagueMatch $m) => $this->serializeMatch($m))->values(),
            'has_more_matches' => $matches->hasMorePages(),
            'next_matches_page' => $matches->hasMorePages() ? $matches->currentPage() + 1 : null,
            'news' => $news->map(fn (NewsArticle $a) => $this->serializeArticle($a))->values(),
            'transfers' => $transfers->map(fn (Transfer $t) => $this->serializeTransfer($t))->values(),
        ]);
    }

    public function playerShow(ClubMember $member): JsonResponse
    {
        abort_if($member->member_type !== 'player', 404);
        $member->load('club');

        $currentSeason = SiteSetting::currentSeason();
        $playerName = trim($member->name);

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub', 'events'])
            ->whereIn('status', ['live', 'finished'])
            ->orderByDesc('kickoff_at')
            ->get();

        $seasonStats = [
            'matches_played' => 0,
            'starts' => 0,
            'sub_appearances' => 0,
            'minutes_played' => 0,
            'goals' => 0,
            'yellow_cards' => 0,
            'red_cards' => 0,
            'motm' => 0,
        ];
        $careerStats = $seasonStats;
        $appearances = [];

        foreach ($matches as $match) {
            $homeStarters = array_map('intval', $match->home_squad['starters'] ?? []);
            $awayStarters = array_map('intval', $match->away_squad['starters'] ?? []);
            $homeSubs = array_map('intval', $match->home_squad['substitutes'] ?? []);
            $awaySubs = array_map('intval', $match->away_squad['substitutes'] ?? []);

            $isStarter = in_array($member->id, $homeStarters, true) || in_array($member->id, $awayStarters, true);
            $isInSubList = in_array($member->id, $homeSubs, true) || in_array($member->id, $awaySubs, true);
            $subbedIn = $match->events->contains(fn ($ev) => $ev->event_type === 'substitution' && $ev->player_name && str_contains($ev->player_name, "دخول: {$playerName}"));

            $goalsInMatch = 0;
            foreach ($match->scorers ?? [] as $scorer) {
                $scorerName = is_array($scorer['player'] ?? null)
                    ? trim((string) ($scorer['player']['ar'] ?? $scorer['player']['en'] ?? ''))
                    : trim((string) ($scorer['player'] ?? ''));
                $scorerClubId = ($scorer['team'] ?? 'home') === 'away' ? $match->away_club_id : $match->home_club_id;
                if ($scorerName === $playerName && ($scorerClubId === $member->club_id || $isStarter || $isInSubList || $subbedIn)) {
                    $goalsInMatch++;
                }
            }

            $yellowInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'yellow_card' && trim((string) $ev->player_name) === $playerName)->count();
            $redInMatch = $match->events->filter(fn ($ev) => $ev->event_type === 'red_card' && trim((string) $ev->player_name) === $playerName)->count();
            $isMotm = trim((string) $match->man_of_the_match) === $playerName
                && ($match->man_of_the_match_club_id === null || $match->man_of_the_match_club_id === $member->club_id);

            $played = $isStarter || $subbedIn || $goalsInMatch > 0 || $yellowInMatch > 0 || $redInMatch > 0;
            if (! $played && ! $isInSubList && ! $isMotm) {
                continue;
            }

            $minutesInMatch = $member->matchMinutesPlayed($match, $isStarter, $subbedIn, $played);

            if ($played) {
                $careerStats['matches_played']++;
                $careerStats['minutes_played'] += $minutesInMatch;
                $isStarter ? $careerStats['starts']++ : $careerStats['sub_appearances']++;
            }
            $careerStats['goals'] += $goalsInMatch;
            $careerStats['yellow_cards'] += $yellowInMatch;
            $careerStats['red_cards'] += $redInMatch;
            if ($isMotm) {
                $careerStats['motm']++;
            }

            if (($match->season ?: $currentSeason) === $currentSeason) {
                if ($played) {
                    $seasonStats['matches_played']++;
                    $seasonStats['minutes_played'] += $minutesInMatch;
                    $isStarter ? $seasonStats['starts']++ : $seasonStats['sub_appearances']++;
                }
                $seasonStats['goals'] += $goalsInMatch;
                $seasonStats['yellow_cards'] += $yellowInMatch;
                $seasonStats['red_cards'] += $redInMatch;
                if ($isMotm) {
                    $seasonStats['motm']++;
                }
            }

            if ($played && count($appearances) < 10) {
                $appearances[] = [
                    'match_slug' => $match->slug,
                    'round' => $match->round,
                    'season' => $match->season,
                    'status' => $match->status,
                    'home_name' => $match->homeClub?->short_name ?: ($match->homeClub?->translate('name', 'ar') ?? ''),
                    'away_name' => $match->awayClub?->short_name ?: ($match->awayClub?->translate('name', 'ar') ?? ''),
                    'home_score' => $match->home_score,
                    'away_score' => $match->away_score,
                    'kickoff_label' => $match->kickoff_at?->locale('ar')->translatedFormat('j F Y'),
                    'started' => $isStarter,
                    'minutes' => $minutesInMatch,
                    'goals' => $goalsInMatch,
                    'motm' => $isMotm,
                ];
            }
        }

        return response()->json([
            'player' => [
                'id' => $member->id,
                'slug' => $member->slug,
                'name' => $member->name,
                'role' => $member->role,
                'squad_number' => $member->squad_number,
                'nationality' => $member->nationality,
                'photo_url' => $member->photoUrl(),
                'club' => $member->club ? $this->serializeClub($member->club) : null,
            ],
            'current_season' => $currentSeason,
            'season_stats' => $seasonStats,
            'career_stats' => $careerStats,
            'appearances' => $appearances,
        ]);
    }

    public function notificationsFeed(Request $request): JsonResponse
    {
        LeagueMatch::autoStartDueMatches();
        LeagueMatch::autoFinishElapsedMatches();

        $clubIds = collect(explode(',', $request->string('club_ids')->toString()))
            ->filter(fn ($v) => ctype_digit(trim($v)))
            ->map(fn ($v) => (int) trim($v))
            ->values()
            ->all();

        $matchIds = collect(explode(',', $request->string('match_ids')->toString()))
            ->filter(fn ($v) => ctype_digit(trim($v)))
            ->map(fn ($v) => (int) trim($v))
            ->values()
            ->all();

        $latestNews = NewsArticle::query()
            ->published()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (NewsArticle $a) => [
                'id' => $a->id,
                'slug' => $a->slug,
                'title' => $a->translate('title', 'ar'),
                'thumbnail_url' => $a->thumbnailUrl(),
                'published_label' => $a->published_at?->locale('ar')->translatedFormat('j F Y'),
            ])
            ->values();

        $latestMatches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (LeagueMatch $m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'round' => $m->round,
                'status' => $m->status,
                'home_club_id' => $m->home_club_id,
                'away_club_id' => $m->away_club_id,
                'home_name' => $m->homeClub?->translate('name', 'ar'),
                'away_name' => $m->awayClub?->translate('name', 'ar'),
                'home_score' => $m->home_score,
                'away_score' => $m->away_score,
                'kickoff_label' => $m->kickoff_at?->locale('ar')->translatedFormat('j F H:i'),
            ])
            ->values();

        $latestResults = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('status', 'finished')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (LeagueMatch $m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'round' => $m->round,
                'home_club_id' => $m->home_club_id,
                'away_club_id' => $m->away_club_id,
                'home_name' => $m->homeClub?->translate('name', 'ar'),
                'away_name' => $m->awayClub?->translate('name', 'ar'),
                'home_score' => $m->home_score,
                'away_score' => $m->away_score,
            ])
            ->values();

        $commentaryQuery = MatchEvent::query()
            ->with(['match.homeClub', 'match.awayClub', 'club'])
            ->latest('id');

        if ($clubIds !== [] || $matchIds !== []) {
            $commentaryQuery->where(function ($q) use ($clubIds, $matchIds) {
                if ($matchIds !== []) {
                    $q->orWhereIn('league_match_id', $matchIds);
                }
                if ($clubIds !== []) {
                    $q->orWhereIn('club_id', $clubIds)
                        ->orWhereHas('match', function ($m) use ($clubIds) {
                            $m->whereIn('home_club_id', $clubIds)
                                ->orWhereIn('away_club_id', $clubIds);
                        });
                }
            });
        }

        $commentary = ($clubIds === [] && $matchIds === [])
            ? collect()
            : $commentaryQuery->limit(15)->get()->map(fn (MatchEvent $e) => [
                'id' => $e->id,
                'match_id' => $e->league_match_id,
                'match_slug' => $e->match?->slug,
                'home_name' => $e->match?->homeClub?->translate('name', 'ar'),
                'away_name' => $e->match?->awayClub?->translate('name', 'ar'),
                'minute' => $e->displayMinute(false),
                'event_type' => $e->event_type,
                'icon' => $e->typeIcon(),
                'label' => $e->typeLabel(),
                'player_name' => $e->player_name,
                'description' => $e->description,
            ])->values();

        $motmOpen = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->where('status', 'live')
            ->get()
            ->filter(fn (LeagueMatch $m) => $m->currentMinute() >= 70)
            ->map(fn (LeagueMatch $m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'round' => $m->round,
                'minute' => $m->currentMinute(),
                'home_name' => $m->homeClub?->translate('name', 'ar'),
                'away_name' => $m->awayClub?->translate('name', 'ar'),
            ])
            ->values();

        return response()->json([
            'news' => $latestNews,
            'matches' => $latestMatches,
            'results' => $latestResults,
            'commentary' => $commentary,
            'motm_open' => $motmOpen,
        ]);
    }

    private function serializeClub(Club $club): array
    {
        return [
            'id' => $club->id,
            'slug' => $club->slug,
            'short_name' => $club->short_name,
            'name' => $club->translate('name', 'ar'),
            'city' => $club->translate('city', 'ar'),
            'stadium' => $club->translate('stadium', 'ar'),
            'founded_year' => $club->founded_year,
            'titles_count' => $club->titles_count,
            'primary_color' => $club->primary_color,
            'secondary_color' => $club->secondary_color,
            'logo_url' => $club->logoUrl(),
        ];
    }

    private function serializeArticle(NewsArticle $article, bool $includeBody = false): array
    {
        $data = [
            'id' => $article->id,
            'slug' => $article->slug,
            'category' => $article->category,
            'title' => $article->translate('title', 'ar'),
            'excerpt' => $article->translate('excerpt', 'ar'),
            'author_name' => $article->author_name,
            'reading_minutes' => $article->reading_minutes,
            'is_featured' => (bool) $article->is_featured,
            'thumbnail_url' => $article->thumbnailUrl(),
            'published_at' => $article->published_at?->toIso8601String(),
            'published_label' => $article->published_at?->locale('ar')->translatedFormat('j F Y'),
            'club' => $article->club ? $this->serializeClub($article->club) : null,
        ];

        if ($includeBody) {
            $data['body_html'] = $article->translate('body', 'ar');
            $data['body_text'] = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $data['body_html']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        }

        return $data;
    }

    private function serializeMatch(LeagueMatch $match): array
    {
        return [
            'id' => $match->id,
            'slug' => $match->slug,
            'season' => $match->season,
            'round' => $match->round,
            'status' => $match->status,
            'match_phase' => $match->match_phase,
            'current_minute' => $match->status === 'live' ? $match->currentMinute() : null,
            'period_started_at' => $match->period_started_at?->toIso8601String(),
            'added_time' => $match->added_time ?? 0,
            'auto_finish' => (bool) $match->auto_finish,
            'server_now' => now()->toIso8601String(),
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'venue' => $match->translate('venue', 'ar'),
            'kickoff_at' => $match->kickoff_at?->toIso8601String(),
            'kickoff_label' => $match->kickoff_at?->locale('ar')->translatedFormat('j F H:i'),
            'home_club' => $match->homeClub ? $this->serializeClub($match->homeClub) : null,
            'away_club' => $match->awayClub ? $this->serializeClub($match->awayClub) : null,
            'scorers' => collect($match->scorers ?? [])->map(function ($s) {
                $player = is_array($s['player'] ?? null)
                    ? ($s['player']['ar'] ?? $s['player']['en'] ?? '')
                    : ($s['player'] ?? '');

                return [
                    'player' => $player,
                    'minute' => $s['minute'] ?? null,
                    'team' => $s['team'] ?? 'home',
                ];
            })->values(),
        ];
    }

    private function serializeStandingRow(array $row): array
    {
        return [
            'position' => $row['position'],
            'played' => $row['played'],
            'won' => $row['won'],
            'drawn' => $row['drawn'],
            'lost' => $row['lost'],
            'gf' => $row['gf'],
            'ga' => $row['ga'],
            'gd' => $row['gd'],
            'points' => $row['points'],
            'form' => $row['form'],
            'is_live' => (bool) ($row['is_live'] ?? false),
            'club' => $this->serializeClub($row['club']),
        ];
    }

    private function serializeScorer(LeagueScorer $scorer): array
    {
        return [
            'id' => $scorer->id,
            'player_name' => $scorer->player_name,
            'player_slug' => $scorer->playerProfile()?->slug,
            'goals' => $scorer->goals,
            'assists' => $scorer->assists,
            'matches_played' => $scorer->matches_played,
            'photo_url' => $scorer->photoUrl(),
            'club' => $scorer->club ? $this->serializeClub($scorer->club) : null,
        ];
    }

    private function serializeTransfer(Transfer $transfer): array
    {
        return [
            'id' => $transfer->id,
            'player_name' => $transfer->translate('player_name', 'ar'),
            'from_club' => $transfer->fromClubName(),
            'to_club' => $transfer->toClubName(),
            'fee' => $transfer->translate('fee', 'ar'),
            'status' => $transfer->status,
            'announced_at' => $transfer->announced_at?->locale('ar')->translatedFormat('j F Y'),
        ];
    }
}
