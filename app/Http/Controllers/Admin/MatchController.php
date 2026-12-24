<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\MatchEvent;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatchController extends Controller
{
    public function index(Request $request): View
    {
        LeagueMatch::autoFinishElapsedMatches();

        $selectedRound = $request->filled('round') && ctype_digit((string) $request->input('round'))
            ? (int) $request->input('round')
            : null;
        $selectedCompetition = $request->string('competition')->toString();
        if ($selectedCompetition !== '' && ! array_key_exists($selectedCompetition, LeagueMatch::competitionsMap())) {
            $selectedCompetition = '';
        }

        $q = trim($request->string('q')->toString());

        $rounds = LeagueMatch::query()
            ->select('round')
            ->distinct()
            ->orderBy('round')
            ->pluck('round');

        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->when($selectedRound !== null, fn ($query) => $query->where('round', $selectedRound))
            ->when($selectedCompetition !== '', fn ($query) => $query->where('competition', $selectedCompetition))
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('slug', 'like', $like)
                        ->orWhere('season', 'like', $like)
                        ->orWhereHas('homeClub', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like))
                        ->orWhereHas('awayClub', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
                });
            })
            ->orderByDesc('kickoff_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.matches.index', compact('matches', 'rounds', 'selectedRound', 'selectedCompetition', 'q'));
    }

    public function create(Request $request): View
    {
        $clubs = Club::query()->orderBy('is_foreign')->orderBy('short_name')->get();
        $competitions = LeagueMatch::competitionsMap();
        $selectedCompetition = $request->string('competition')->toString();
        if ($selectedCompetition === '' || ! array_key_exists($selectedCompetition, $competitions)) {
            $selectedCompetition = 'ligue_1';
        }

        return view('admin.matches.form', [
            'match' => new LeagueMatch([
                'competition' => $selectedCompetition,
                'season' => SiteSetting::currentSeason(),
                'round' => $selectedCompetition === 'ligue_1' ? 15 : 1,
                'status' => 'scheduled',
                'first_half_added_time' => 0,
                'added_time' => 0,
                'auto_finish' => true,
                'kickoff_at' => now()->addDays(3)->setTime(14, 30),
            ]),
            'clubs' => $clubs,
            'clubMembersByClub' => $this->getClubMembersGrouped(),
            'roundUsage' => $this->buildRoundUsageMap(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateMatch($request);
        if ($roundErrors = $this->validateLeagueRoundConstraints($data)) {
            return back()->withInput()->withErrors($roundErrors);
        }

        $data = $this->syncLiveTiming($data);
        $match = LeagueMatch::create($data);

        if ($match->status === 'finished') {
            $match->syncScorersToLeaderboard();
        }

        return redirect()->route('admin.matches.index')->with('success', 'تمت إضافة المباراة بنجاح.');
    }

    public function edit(LeagueMatch $match): View
    {
        $match->autoFinishIfElapsed();
        $match->load(['homeClub', 'awayClub', 'events.club']);
        $clubs = Club::query()->orderBy('is_foreign')->orderBy('short_name')->get();

        $homePlayers = $this->getClubPlayerNames($match->home_club_id);
        $awayPlayers = $this->getClubPlayerNames($match->away_club_id);
        [$homeCommentaryPlayers, $homeSubInPlayers] = $this->getMatchCommentaryPlayerLists($match, $match->home_squad, $homePlayers);
        [$awayCommentaryPlayers, $awaySubInPlayers] = $this->getMatchCommentaryPlayerLists($match, $match->away_squad, $awayPlayers);
        $clubMembersByClub = $this->getClubMembersGrouped();
        $motmVotes = $match->motmVotesSummary();
        $participatingMotmIds = $match->participatingPlayerIds();
        $roundUsage = $this->buildRoundUsageMap($match->id);

        return view('admin.matches.form', compact(
            'match',
            'clubs',
            'homePlayers',
            'awayPlayers',
            'homeCommentaryPlayers',
            'awayCommentaryPlayers',
            'homeSubInPlayers',
            'awaySubInPlayers',
            'clubMembersByClub',
            'motmVotes',
            'participatingMotmIds',
            'roundUsage'
        ));
    }

    /**
     * Build [onPitchPlayers, benchPlayers] for live commentary & substitution selectors.
     *
     * @param  array<string, mixed>|null  $squad
     * @param  array<string, string>  $fallbackPlayers
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function getMatchCommentaryPlayerLists(LeagueMatch $match, ?array $squad, array $fallbackPlayers): array
    {
        $starterIds = array_map('intval', $squad['starters'] ?? []);
        $subIds = array_map('intval', $squad['substitutes'] ?? []);

        if ($starterIds === [] && $subIds === []) {
            return [$fallbackPlayers, $fallbackPlayers];
        }

        $subbedOutNames = [];
        $subbedInNames = [];
        foreach ($match->events->where('event_type', 'substitution') as $event) {
            $raw = (string) ($event->player_name ?? '');
            if (preg_match('/خروج:\s*([^|]+)/u', $raw, $m)) {
                $subbedOutNames[trim($m[1])] = true;
            }
            if (preg_match('/دخول:\s*([^|]+)/u', $raw, $m)) {
                $subbedInNames[trim($m[1])] = true;
            }
        }

        $members = ClubMember::query()
            ->whereIn('id', array_unique(array_merge($starterIds, $subIds)))
            ->orderBy('squad_number')
            ->orderBy('name')
            ->get(['id', 'name', 'squad_number'])
            ->keyBy('id');

        $format = fn (ClubMember $m): string => $m->squad_number ? "#{$m->squad_number} {$m->name}" : $m->name;

        $onPitch = [];
        foreach ($starterIds as $id) {
            $m = $members->get($id);
            if ($m) {
                $onPitch[$m->name] = $format($m);
            }
        }

        $bench = [];
        foreach ($subIds as $id) {
            $m = $members->get($id);
            if (! $m) {
                continue;
            }
            if (isset($subbedInNames[$m->name])) {
                $onPitch[$m->name] = $format($m);
            } else {
                $bench[$m->name] = $format($m);
            }
        }

        return [$onPitch, $bench];
    }

    /**
     * Build a map of already-scheduled clubs and match counts per (competition|season|round).
     *
     * @return array{used_clubs: array<string, array<int, int>>, counts: array<string, int>, max_per_round: array<string, int>}
     */
    private function buildRoundUsageMap(?int $ignoreMatchId = null): array
    {
        $competitions = LeagueMatch::competitionsMap();
        $maxPerRound = [];
        foreach ($competitions as $key => $meta) {
            $isLeague = $key === 'ligue_1' || ($meta['format'] ?? '') === 'league';
            if ($isLeague) {
                $teamsCount = (int) ($meta['teams_count'] ?? 16);
                $maxPerRound[$key] = $teamsCount >= 2 ? intdiv($teamsCount, 2) : 8;
            }
        }

        $usedClubs = [];
        $counts = [];

        $rows = LeagueMatch::query()
            ->when($ignoreMatchId !== null, fn ($q) => $q->where('id', '!=', $ignoreMatchId))
            ->get(['competition', 'season', 'round', 'home_club_id', 'away_club_id']);

        foreach ($rows as $row) {
            $comp = $row->competition ?: 'ligue_1';
            $key = "{$comp}|{$row->season}|{$row->round}";
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $usedClubs[$key][] = (int) $row->home_club_id;
            $usedClubs[$key][] = (int) $row->away_club_id;
        }

        foreach ($usedClubs as $key => $ids) {
            $usedClubs[$key] = array_values(array_unique($ids));
        }

        return [
            'used_clubs' => $usedClubs,
            'counts' => $counts,
            'max_per_round' => $maxPerRound,
        ];
    }

    /**
     * Enforce that in league competitions each round has at most 8 matches and each club plays once per round.
     *
     * @return array<string, string>|null
     */
    private function validateLeagueRoundConstraints(array $data, ?LeagueMatch $ignoreMatch = null): ?array
    {
        $compKey = $data['competition'] ?? 'ligue_1';
        $competitions = LeagueMatch::competitionsMap();
        $meta = $competitions[$compKey] ?? null;
        $isLeague = $compKey === 'ligue_1' || ($meta['format'] ?? '') === 'league';

        if (! $isLeague) {
            return null;
        }

        $teamsCount = (int) ($meta['teams_count'] ?? 16);
        $maxMatches = $teamsCount >= 2 ? intdiv($teamsCount, 2) : 8;

        $existing = LeagueMatch::query()
            ->where(function ($q) use ($compKey) {
                $q->where('competition', $compKey);
                if ($compKey === 'ligue_1') {
                    $q->orWhereNull('competition');
                }
            })
            ->where('season', $data['season'])
            ->where('round', (int) $data['round'])
            ->when($ignoreMatch !== null, fn ($q) => $q->where('id', '!=', $ignoreMatch->id))
            ->get(['home_club_id', 'away_club_id']);

        if ($existing->count() >= $maxMatches) {
            return [
                'round' => "اكتملت هذه الجولة بالفعل ({$maxMatches} مباريات كحد أقصى في الجولة).",
            ];
        }

        $homeId = (int) $data['home_club_id'];
        $awayId = (int) $data['away_club_id'];
        $usedClubIds = $existing->flatMap(fn ($m) => [(int) $m->home_club_id, (int) $m->away_club_id])->unique()->all();

        if (in_array($homeId, $usedClubIds, true)) {
            return [
                'home_club_id' => 'الفريق المضيف لديه مباراة مسجلة بالفعل في هذه الجولة (كل نادٍ يلعب مباراة واحدة فقط في الجولة).',
            ];
        }

        if (in_array($awayId, $usedClubIds, true)) {
            return [
                'away_club_id' => 'الفريق الضيف لديه مباراة مسجلة بالفعل في هذه الجولة (كل نادٍ يلعب مباراة واحدة فقط في الجولة).',
            ];
        }

        return null;
    }

    /**
     * @return array<int, array<int, array{id: int, name: string, squad_number: int|null, role: string|null}>>
     */
    private function getClubMembersGrouped(): array
    {
        return ClubMember::query()
            ->where('member_type', 'player')
            ->orderBy('sort_order')
            ->orderBy('squad_number')
            ->orderBy('name')
            ->get(['id', 'club_id', 'name', 'squad_number', 'role'])
            ->groupBy('club_id')
            ->map(fn ($members) => $members->map(fn (ClubMember $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'squad_number' => $m->squad_number,
                'role' => $m->role,
            ])->values()->all())
            ->toArray();
    }

    private function getClubPlayerNames(int $clubId): array
    {
        $members = ClubMember::query()
            ->where('club_id', $clubId)
            ->where('member_type', 'player')
            ->orderBy('squad_number')
            ->orderBy('name')
            ->get(['name', 'squad_number'])
            ->mapWithKeys(fn ($m) => [$m->name => $m->squad_number ? "#{$m->squad_number} {$m->name}" : $m->name])
            ->toArray();

        $scorers = LeagueScorer::query()
            ->where('club_id', $clubId)
            ->orderByDesc('goals')
            ->pluck('player_name')
            ->all();

        foreach ($scorers as $name) {
            if (! isset($members[$name])) {
                $members[$name] = $name;
            }
        }

        return $members;
    }

    public function update(Request $request, LeagueMatch $match): RedirectResponse
    {
        $data = $this->validateMatch($request, $match);
        if ($roundErrors = $this->validateLeagueRoundConstraints($data, $match)) {
            return back()->withInput()->withErrors($roundErrors);
        }

        $data = $this->syncLiveTiming($data, $match);

        $match->fill($data);
        $participatingIds = $match->participatingPlayerIds();
        $motmName = trim((string) ($data['man_of_the_match'] ?? ''));
        if ($motmName !== '' && $participatingIds !== []) {
            $participatingNames = ClubMember::query()
                ->whereIn('id', $participatingIds)
                ->pluck('name')
                ->map(fn ($n) => trim((string) $n))
                ->all();

            if (! in_array($motmName, $participatingNames, true)) {
                return back()
                    ->withInput()
                    ->withErrors(['man_of_the_match' => 'رجل المباراة يجب أن يكون من اللاعبين المشاركين في دقائق المباراة.']);
            }
        }

        $match->save();

        if ($match->status === 'finished') {
            $match->syncScorersToLeaderboard();
        }

        return redirect()->route('admin.matches.index')->with('success', 'تم تحديث المباراة بنجاح.');
    }

    public function destroy(LeagueMatch $match): RedirectResponse
    {
        $match->delete();

        return redirect()->route('admin.matches.index')->with('success', 'تم حذف المباراة بنجاح.');
    }

    public function destroyAll(): RedirectResponse
    {
        MatchEvent::query()->delete();
        LeagueMatch::query()->delete();

        return redirect()->route('admin.matches.index')->with('success', 'تم حذف جميع المباريات والنتائج بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        MatchEvent::whereIn('league_match_id', $validated['ids'])->delete();
        LeagueMatch::whereIn('id', $validated['ids'])->delete();

        return redirect()->route('admin.matches.index')->with('success', 'تم حذف المباريات المحددة بنجاح.');
    }

    public function auditConstraints(): RedirectResponse
    {
        $competitions = LeagueMatch::competitionsMap();
        $matches = LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->orderBy('season')
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        $groups = [];
        foreach ($matches as $match) {
            $compKey = $match->competition ?: 'ligue_1';
            $meta = $competitions[$compKey] ?? null;
            $isLeague = $compKey === 'ligue_1' || ($meta['format'] ?? '') === 'league';
            if (! $isLeague) {
                continue;
            }

            $season = $match->season ?: SiteSetting::currentSeason();
            $round = (int) $match->round;
            $groupKey = "{$compKey}|{$season}|{$round}";
            $groups[$groupKey]['meta'] = [
                'competition' => $compKey,
                'competition_label' => $meta['label'] ?? $compKey,
                'season' => $season,
                'round' => $round,
                'max_matches' => ((int) ($meta['teams_count'] ?? 16)) >= 2
                    ? intdiv((int) ($meta['teams_count'] ?? 16), 2)
                    : 8,
            ];
            $groups[$groupKey]['matches'][] = $match;
        }

        $issues = [];
        foreach ($groups as $group) {
            $meta = $group['meta'];
            /** @var array<int, LeagueMatch> $groupMatches */
            $groupMatches = $group['matches'];
            $messages = [];
            $flaggedMatches = [];

            if (count($groupMatches) > $meta['max_matches']) {
                $messages[] = "عدد المباريات في الجولة (" . count($groupMatches) . ") يتجاوز الحد الأقصى ({$meta['max_matches']}).";
            }

            $clubMatches = [];
            foreach ($groupMatches as $m) {
                $homeName = $m->homeClub?->translate('name', 'ar') ?? "#{$m->home_club_id}";
                $awayName = $m->awayClub?->translate('name', 'ar') ?? "#{$m->away_club_id}";
                $matchInfo = [
                    'id' => $m->id,
                    'label' => "{$homeName} ضد {$awayName}",
                    'edit_url' => route('admin.matches.edit', $m),
                ];

                if ((int) $m->home_club_id === (int) $m->away_club_id) {
                    $messages[] = "نفس النادي يواجه نفسه في المباراة: {$matchInfo['label']}.";
                    $flaggedMatches[$m->id] = $matchInfo;
                }

                $clubMatches[(int) $m->home_club_id][] = $matchInfo;
                $clubMatches[(int) $m->away_club_id][] = $matchInfo;
            }

            foreach ($clubMatches as $clubId => $list) {
                if (count($list) > 1) {
                    $firstMatch = collect($groupMatches)->first(fn ($m) => (int) $m->home_club_id === $clubId || (int) $m->away_club_id === $clubId);
                    $clubName = $firstMatch && (int) $firstMatch->home_club_id === $clubId
                        ? ($firstMatch->homeClub?->translate('name', 'ar') ?? "#{$clubId}")
                        : ($firstMatch?->awayClub?->translate('name', 'ar') ?? "#{$clubId}");

                    $messages[] = "النادي «{$clubName}» لديه " . count($list) . " مباريات في نفس الجولة.";
                    foreach ($list as $item) {
                        $flaggedMatches[$item['id']] = $item;
                    }
                }
            }

            if ($messages !== []) {
                $issues[] = [
                    'competition' => $meta['competition'],
                    'competition_label' => $meta['competition_label'],
                    'season' => $meta['season'],
                    'round' => $meta['round'],
                    'messages' => array_values(array_unique($messages)),
                    'matches' => array_values($flaggedMatches),
                    'filter_url' => route('admin.matches.index', [
                        'competition' => $meta['competition'],
                        'round' => $meta['round'],
                    ]),
                ];
            }
        }

        if ($issues === []) {
            return back()->with('success', 'فحص المباريات والجولات: جميع المباريات والجولات مطابقة للقيود (لا توجد مخالفات).');
        }

        return back()->with('round_audit_issues', $issues);
    }

    public function start(LeagueMatch $match): RedirectResponse
    {
        $match->update([
            'status' => 'live',
            'match_phase' => 'first_half',
            'period_started_at' => now(),
            'minute' => 1,
            'home_score' => $match->home_score ?? 0,
            'away_score' => $match->away_score ?? 0,
        ]);

        return back()->with('success', 'تم بدء المباراة — الشوط الأول جارٍ الآن.');
    }

    public function halftime(LeagueMatch $match): RedirectResponse
    {
        $match->update([
            'status' => 'live',
            'match_phase' => 'halftime',
            'period_started_at' => null,
            'minute' => 45,
        ]);

        return back()->with('success', 'المباراة الآن في استراحة ما بين الشوطين.');
    }

    public function secondHalf(LeagueMatch $match): RedirectResponse
    {
        $match->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'period_started_at' => now(),
            'minute' => 46,
        ]);

        return back()->with('success', 'تم بدء الشوط الثاني.');
    }

    public function finish(LeagueMatch $match): RedirectResponse
    {
        $match->update([
            'status' => 'finished',
            'match_phase' => 'finished',
            'period_started_at' => null,
            'minute' => 90,
            'home_score' => $match->home_score ?? 0,
            'away_score' => $match->away_score ?? 0,
        ]);

        $match->syncScorersToLeaderboard();

        return back()->with('success', 'تم إنهاء المباراة وتحديث جدول الترتيب والهدافين.');
    }

    public function storeEvent(Request $request, LeagueMatch $match): RedirectResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', Rule::in(array_keys(MatchEvent::EVENT_TYPES))],
            'penalty_outcome' => ['nullable', Rule::in(['awarded', 'scored', 'missed'])],
            'minute' => ['nullable', 'regex:/^\d{1,3}(\s*\+\s*\d{1,2})?$/'],
            'added_minute' => ['nullable', 'integer', 'min:0', 'max:30'],
            'club_id' => ['nullable', 'exists:clubs,id'],
            'player_name' => ['nullable', 'string', 'max:120'],
            'assist_player_name' => ['nullable', 'string', 'max:120'],
            'player_out' => ['nullable', 'string', 'max:120'],
            'player_in' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $rawMinute = isset($validated['minute']) ? trim((string) $validated['minute']) : '';
        $addedMinute = isset($validated['added_minute']) && (int) $validated['added_minute'] > 0
            ? (int) $validated['added_minute']
            : null;

        if ($rawMinute !== '' && preg_match('/^(\d{1,3})\s*\+\s*(\d{1,2})$/', $rawMinute, $parts)) {
            $minute = max(1, min(130, (int) $parts[1]));
            $parsedAdded = min(30, (int) $parts[2]);
            $addedMinute = $parsedAdded > 0 ? $parsedAdded : null;
        } elseif ($rawMinute !== '') {
            $minute = max(1, min(130, (int) $rawMinute));
        } else {
            $minute = (int) ($match->currentMinute() ?? 1);
        }

        $playerName = $validated['player_name'] ?? null;

        if ($validated['event_type'] === 'substitution') {
            $playerOut = trim((string) ($validated['player_out'] ?? ''));
            $playerIn = trim((string) ($validated['player_in'] ?? ''));

            if ($playerOut !== '' && $playerIn !== '') {
                $playerName = "خروج: {$playerOut} | دخول: {$playerIn}";
            } elseif ($playerOut !== '') {
                $playerName = "خروج: {$playerOut}";
            } elseif ($playerIn !== '') {
                $playerName = "دخول: {$playerIn}";
            }
        }

        $eventType = $validated['event_type'];
        if ($eventType === 'penalty') {
            $eventType = match ($validated['penalty_outcome'] ?? 'awarded') {
                'scored' => 'penalty_goal',
                'missed' => 'missed_penalty',
                default => 'penalty',
            };
        }

        $assistPlayerName = $eventType === 'goal'
            ? (trim((string) ($validated['assist_player_name'] ?? '')) ?: null)
            : null;

        $match->events()->create([
            'event_type' => $eventType,
            'minute' => $minute,
            'added_minute' => $addedMinute,
            'club_id' => $validated['club_id'] ?? null,
            'player_name' => $playerName,
            'assist_player_name' => $assistPlayerName,
            'description' => trim((string) ($validated['description'] ?? '')),
        ]);

        // Auto-generate a red card commentary if a player receives a second yellow card
        if ($eventType === 'yellow_card' && filled($playerName)) {
            $yellowCount = $match->events()
                ->where('event_type', 'yellow_card')
                ->where('player_name', $playerName)
                ->when(! empty($validated['club_id']), fn ($q) => $q->where('club_id', (int) $validated['club_id']))
                ->count();

            $hasRedCard = $match->events()
                ->where('event_type', 'red_card')
                ->where('player_name', $playerName)
                ->when(! empty($validated['club_id']), fn ($q) => $q->where('club_id', (int) $validated['club_id']))
                ->exists();

            if ($yellowCount >= 2 && ! $hasRedCard) {
                $match->events()->create([
                    'event_type' => 'red_card',
                    'minute' => $minute,
                    'added_minute' => $addedMinute,
                    'club_id' => $validated['club_id'] ?? null,
                    'player_name' => $playerName,
                    'description' => "بطاقة حمراء لـ {$playerName} بعد حصوله على الإنذار الثاني.",
                ]);
            }
        }

        // Auto-increment score and scorers list when a goal, penalty goal, or own goal is logged
        if (in_array($eventType, ['goal', 'own_goal', 'penalty_goal'], true) && ! empty($validated['club_id'])) {
            $clubId = (int) $validated['club_id'];
            $isOwnGoal = $eventType === 'own_goal';
            $team = null;
            if ($clubId === $match->home_club_id) {
                $team = $isOwnGoal ? 'away' : 'home';
            } elseif ($clubId === $match->away_club_id) {
                $team = $isOwnGoal ? 'home' : 'away';
            }

            if ($team === 'home') {
                $match->home_score = ($match->home_score ?? 0) + 1;
            } elseif ($team === 'away') {
                $match->away_score = ($match->away_score ?? 0) + 1;
            }

            if ($team && ! empty($playerName)) {
                $scorers = $match->scorers ?? [];
                $entry = [
                    'player' => ['ar' => trim($playerName)],
                    'minute' => $minute,
                    'team' => $team,
                ];
                if ($addedMinute !== null) {
                    $entry['added_minute'] = $addedMinute;
                }
                if ($assistPlayerName !== null) {
                    $entry['assist'] = $assistPlayerName;
                }
                if ($isOwnGoal) {
                    $entry['own_goal'] = true;
                }
                $scorers[] = $entry;
                usort($scorers, fn (array $a, array $b) => [$a['minute'], $a['added_minute'] ?? 0] <=> [$b['minute'], $b['added_minute'] ?? 0]);
                $match->scorers = $scorers;
            }

            $match->save();
        } elseif ($eventType === 'disallowed_goal' && ! empty($validated['club_id'])) {
            $clubId = (int) $validated['club_id'];
            $team = null;
            if ($clubId === $match->home_club_id) {
                $team = 'home';
                $match->home_score = max(0, ($match->home_score ?? 0) - 1);
            } elseif ($clubId === $match->away_club_id) {
                $team = 'away';
                $match->away_score = max(0, ($match->away_score ?? 0) - 1);
            }

            if ($team && ! empty($match->scorers)) {
                $scorers = $match->scorers;
                $targetName = trim((string) $playerName);
                for ($i = count($scorers) - 1; $i >= 0; $i--) {
                    if (($scorers[$i]['team'] ?? null) !== $team) {
                        continue;
                    }
                    $entryName = is_array($scorers[$i]['player'] ?? null)
                        ? trim((string) ($scorers[$i]['player']['ar'] ?? $scorers[$i]['player']['en'] ?? ''))
                        : trim((string) ($scorers[$i]['player'] ?? ''));
                    if ($targetName === '' || $entryName === $targetName) {
                        array_splice($scorers, $i, 1);
                        break;
                    }
                }
                $match->scorers = array_values($scorers);
            }

            $match->save();
        }

        return back()->with('success', 'تمت إضافة الحدث والتعليق المباشر.');
    }

    public function updateEvent(Request $request, LeagueMatch $match, MatchEvent $event): RedirectResponse
    {
        if ($event->league_match_id !== $match->id) {
            abort(404);
        }

        $validated = $request->validate([
            'event_type' => ['required', Rule::in(array_keys(MatchEvent::EVENT_TYPES))],
            'minute' => ['required', 'integer', 'min:1', 'max:130'],
            'added_minute' => ['nullable', 'integer', 'min:0', 'max:30'],
            'club_id' => ['nullable', 'exists:clubs,id'],
            'player_name' => ['nullable', 'string', 'max:120'],
            'assist_player_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $newType = $validated['event_type'];
        $newMinute = (int) $validated['minute'];
        $newAdded = isset($validated['added_minute']) && (int) $validated['added_minute'] > 0
            ? (int) $validated['added_minute']
            : null;
        $newClubId = ! empty($validated['club_id']) ? (int) $validated['club_id'] : null;
        $newPlayer = trim((string) ($validated['player_name'] ?? '')) ?: null;
        $newAssist = $newType === 'goal'
            ? (trim((string) ($validated['assist_player_name'] ?? '')) ?: null)
            : null;

        $oldType = $event->event_type;
        $oldClubId = $event->club_id ? (int) $event->club_id : null;
        $oldPlayer = trim((string) ($event->player_name ?? ''));
        $oldMinute = (int) $event->minute;

        $event->update([
            'event_type' => $newType,
            'minute' => $newMinute,
            'added_minute' => $newAdded,
            'club_id' => $newClubId,
            'player_name' => $newPlayer,
            'assist_player_name' => $newAssist,
            'description' => trim((string) ($validated['description'] ?? '')),
        ]);

        $wasGoal = in_array($oldType, ['goal', 'own_goal', 'penalty_goal'], true);
        $isGoal = in_array($newType, ['goal', 'own_goal', 'penalty_goal'], true);

        if ($wasGoal || $isGoal) {
            $scoringTeamFor = function (string $type, ?int $cid) use ($match): ?string {
                $isOwn = $type === 'own_goal';
                if ($cid === $match->home_club_id) {
                    return $isOwn ? 'away' : 'home';
                }
                if ($cid === $match->away_club_id) {
                    return $isOwn ? 'home' : 'away';
                }

                return null;
            };

            $oldTeam = $wasGoal ? $scoringTeamFor($oldType, $oldClubId) : null;
            $newTeam = $isGoal ? $scoringTeamFor($newType, $newClubId) : null;

            // Adjust score if goal status or scoring side changed
            if ($oldTeam !== null && $oldTeam !== $newTeam) {
                if ($oldTeam === 'home') {
                    $match->home_score = max(0, ($match->home_score ?? 0) - 1);
                } elseif ($oldTeam === 'away') {
                    $match->away_score = max(0, ($match->away_score ?? 0) - 1);
                }
            }
            if ($newTeam !== null && $newTeam !== $oldTeam) {
                if ($newTeam === 'home') {
                    $match->home_score = ($match->home_score ?? 0) + 1;
                } elseif ($newTeam === 'away') {
                    $match->away_score = ($match->away_score ?? 0) + 1;
                }
            }

            // Sync matching entry in $match->scorers
            $scorers = $match->scorers ?? [];
            if ($wasGoal && $oldTeam !== null) {
                for ($i = count($scorers) - 1; $i >= 0; $i--) {
                    if (($scorers[$i]['team'] ?? null) !== $oldTeam || (int) ($scorers[$i]['minute'] ?? 0) !== $oldMinute) {
                        continue;
                    }
                    $entryName = is_array($scorers[$i]['player'] ?? null)
                        ? trim((string) ($scorers[$i]['player']['ar'] ?? $scorers[$i]['player']['en'] ?? ''))
                        : trim((string) ($scorers[$i]['player'] ?? ''));
                    if ($oldPlayer === '' || $entryName === $oldPlayer) {
                        array_splice($scorers, $i, 1);
                        break;
                    }
                }
            }

            if ($isGoal && $newTeam !== null && $newPlayer !== null) {
                $entry = [
                    'player' => ['ar' => $newPlayer],
                    'minute' => $newMinute,
                    'team' => $newTeam,
                ];
                if ($newAdded !== null) {
                    $entry['added_minute'] = $newAdded;
                }
                if ($newAssist !== null) {
                    $entry['assist'] = $newAssist;
                }
                if ($newType === 'own_goal') {
                    $entry['own_goal'] = true;
                }
                $scorers[] = $entry;
            }

            usort($scorers, fn (array $a, array $b) => [$a['minute'], $a['added_minute'] ?? 0] <=> [$b['minute'], $b['added_minute'] ?? 0]);
            $match->scorers = array_values($scorers);
            $match->save();
        }

        return back()->with('success', 'تم تحديث الحدث والتعليق المباشر.');
    }

    public function destroyEvent(LeagueMatch $match, MatchEvent $event): RedirectResponse
    {
        if ($event->league_match_id !== $match->id) {
            abort(404);
        }

        $event->delete();

        return back()->with('success', 'تم حذف الحدث.');
    }

    public function adoptMotmWinner(Request $request, LeagueMatch $match): RedirectResponse
    {
        $summary = $match->motmVotesSummary();
        $requestedId = $request->integer('club_member_id');

        $candidate = collect($summary['candidates'])->first(function (array $c) use ($requestedId) {
            return $requestedId > 0 ? $c['id'] === $requestedId : $c['votes'] > 0;
        });

        if (! $candidate) {
            return back()->with('error', 'لا توجد أصوات كافية لاعتماد رجل المباراة.');
        }

        $match->update([
            'man_of_the_match' => $candidate['name'],
            'man_of_the_match_club_id' => $candidate['club_id'],
        ]);

        return back()->with('success', "تم اعتماد {$candidate['name']} كرجل المباراة.");
    }

    public function resetMotmVotes(LeagueMatch $match): RedirectResponse
    {
        $match->motmVotes()->delete();

        return back()->with('success', 'تمت إعادة تعيين أصوات رجل المباراة.');
    }

    private function validateMatch(Request $request, ?LeagueMatch $existing = null): array
    {
        $statKeys = [
            'possession',
            'shots',
            'shots_on_target',
            'corners',
            'fouls',
            'offsides',
            'yellow_cards',
            'red_cards',
        ];

        $rules = [
            'competition' => ['nullable', Rule::in(array_keys(LeagueMatch::competitionsMap()))],
            'season' => ['required', 'string', 'max:20'],
            'round' => ['required', 'integer', 'min:1', 'max:50'],
            'home_club_id' => ['required', 'exists:clubs,id', 'different:away_club_id'],
            'away_club_id' => ['required', 'exists:clubs,id'],
            'home_score' => ['nullable', 'integer', 'min:0', 'max:30'],
            'away_score' => ['nullable', 'integer', 'min:0', 'max:30'],
            'status' => ['required', Rule::in(['scheduled', 'live', 'finished'])],
            'minute' => ['nullable', 'integer', 'min:1', 'max:130'],
            'first_half_added_time' => ['nullable', 'integer', 'min:0', 'max:30'],
            'added_time' => ['nullable', 'integer', 'min:0', 'max:30'],
            'auto_finish' => ['nullable', 'boolean'],
            'kickoff_at' => ['required', 'date'],
            'venue.ar' => ['nullable', 'string', 'max:150'],
            'man_of_the_match' => ['nullable', 'string', 'max:150'],
            'man_of_the_match_club_id' => ['nullable', 'exists:clubs,id'],
            'scorers_rows' => ['nullable', 'array'],
            'scorers_rows.*.player' => ['nullable', 'string', 'max:120'],
            'scorers_rows.*.minute' => ['nullable', 'integer', 'min:1', 'max:130'],
            'scorers_rows.*.team' => ['nullable', Rule::in(['home', 'away'])],
            'home_formation' => ['nullable', 'string', Rule::in(LeagueMatch::FORMATIONS)],
            'away_formation' => ['nullable', 'string', Rule::in(LeagueMatch::FORMATIONS)],
            'home_squad' => ['nullable', 'array'],
            'home_squad.captain_id' => ['nullable', 'integer', 'exists:club_members,id'],
            'home_squad.starters' => ['nullable', 'array'],
            'home_squad.starters.*' => ['integer', 'exists:club_members,id'],
            'home_squad.substitutes' => ['nullable', 'array'],
            'home_squad.substitutes.*' => ['integer', 'exists:club_members,id'],
            'away_squad' => ['nullable', 'array'],
            'away_squad.captain_id' => ['nullable', 'integer', 'exists:club_members,id'],
            'away_squad.starters' => ['nullable', 'array'],
            'away_squad.starters.*' => ['integer', 'exists:club_members,id'],
            'away_squad.substitutes' => ['nullable', 'array'],
            'away_squad.substitutes.*' => ['integer', 'exists:club_members,id'],
        ];

        foreach ($statKeys as $key) {
            $rules["stats.{$key}.home"] = ['nullable', 'integer', 'min:0', 'max:200'];
            $rules["stats.{$key}.away"] = ['nullable', 'integer', 'min:0', 'max:200'];
            $rules["stats.first_half.{$key}.home"] = ['nullable', 'integer', 'min:0', 'max:200'];
            $rules["stats.first_half.{$key}.away"] = ['nullable', 'integer', 'min:0', 'max:200'];
            $rules["stats.second_half.{$key}.home"] = ['nullable', 'integer', 'min:0', 'max:200'];
            $rules["stats.second_half.{$key}.away"] = ['nullable', 'integer', 'min:0', 'max:200'];
        }

        $validated = $request->validate($rules);
        $validated['competition'] = $validated['competition'] ?? 'ligue_1';
        $validated['first_half_added_time'] = (int) ($validated['first_half_added_time'] ?? 0);
        $validated['added_time'] = (int) ($validated['added_time'] ?? 0);
        $validated['auto_finish'] = $request->boolean('auto_finish');

        $newHomeClubId = (int) $validated['home_club_id'];
        $venueAr = trim((string) ($validated['venue']['ar'] ?? ''));
        $oldHomeStadium = $existing?->homeClub?->stadium['ar'] ?? null;
        $homeClubChanged = $existing && $existing->home_club_id !== $newHomeClubId;

        if ($venueAr === '' || ($homeClubChanged && $venueAr === $oldHomeStadium)) {
            $homeClub = Club::find($newHomeClubId);
            $validated['venue'] = [
                'ar' => $homeClub?->stadium['ar'] ?? '',
            ];
        }

        // Normalize match stats (store null if all fields are blank)
        $cleanStats = $this->normalizeStatGroup($validated['stats'] ?? [], $statKeys);

        foreach (['first_half', 'second_half'] as $half) {
            $halfStats = $this->normalizeStatGroup($validated['stats'][$half] ?? [], $statKeys);
            if ($halfStats !== []) {
                $cleanStats[$half] = $halfStats;
            }
        }

        // Auto-fill full-match stats from halves when a key was only entered per half
        foreach ($statKeys as $key) {
            if (isset($cleanStats[$key])) {
                continue;
            }
            $h1 = $cleanStats['first_half'][$key] ?? null;
            $h2 = $cleanStats['second_half'][$key] ?? null;
            if ($h1 === null && $h2 === null) {
                continue;
            }
            if ($key === 'possession') {
                if ($h1 !== null && $h2 !== null) {
                    $cleanStats[$key] = [
                        'home' => (int) round(($h1['home'] + $h2['home']) / 2),
                        'away' => (int) round(($h1['away'] + $h2['away']) / 2),
                    ];
                } else {
                    $single = $h1 ?? $h2;
                    $cleanStats[$key] = [
                        'home' => (int) $single['home'],
                        'away' => (int) $single['away'],
                    ];
                }
            } else {
                $cleanStats[$key] = [
                    'home' => (int) (($h1['home'] ?? 0) + ($h2['home'] ?? 0)),
                    'away' => (int) (($h1['away'] ?? 0) + ($h2['away'] ?? 0)),
                ];
            }
        }

        $validated['stats'] = $cleanStats !== [] ? $cleanStats : null;

        // Normalize goal scorers
        $cleanScorers = [];
        foreach ($validated['scorers_rows'] ?? [] as $row) {
            $player = trim((string) ($row['player'] ?? ''));
            $minute = $row['minute'] ?? null;
            if ($player !== '' && $minute !== null) {
                $cleanScorers[] = [
                    'player' => ['ar' => $player],
                    'minute' => (int) $minute,
                    'team' => $row['team'] ?? 'home',
                ];
            }
        }
        usort($cleanScorers, fn (array $a, array $b) => $a['minute'] <=> $b['minute']);
        $validated['scorers'] = $cleanScorers !== [] ? $cleanScorers : null;
        unset($validated['scorers_rows']);

        $validated['home_formation'] = $validated['home_formation'] ?? null;
        $validated['away_formation'] = $validated['away_formation'] ?? null;
        $validated['home_squad'] = $this->normalizeSquad($validated['home_squad'] ?? null, (int) $validated['home_club_id']);
        $validated['away_squad'] = $this->normalizeSquad($validated['away_squad'] ?? null, (int) $validated['away_club_id']);

        if ($validated['status'] === 'scheduled') {
            $validated['home_score'] = null;
            $validated['away_score'] = null;
            $validated['minute'] = null;
            $validated['match_phase'] = null;
            $validated['period_started_at'] = null;
            $validated['stats'] = null;
            $validated['scorers'] = null;
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $rawStats
     * @param  array<int, string>  $statKeys
     * @return array<string, array{home: int, away: int}>
     */
    private function normalizeStatGroup(array $rawStats, array $statKeys): array
    {
        $clean = [];
        foreach ($statKeys as $key) {
            $homeVal = $rawStats[$key]['home'] ?? null;
            $awayVal = $rawStats[$key]['away'] ?? null;
            if ($homeVal !== null || $awayVal !== null) {
                $clean[$key] = [
                    'home' => (int) ($homeVal ?? 0),
                    'away' => (int) ($awayVal ?? 0),
                ];
            }
        }

        return $clean;
    }

    /**
     * @return array{starters: array<int, int>, substitutes: array<int, int>, captain_id: int|null}|null
     */
    private function normalizeSquad(?array $squadInput, int $clubId): ?array
    {
        if (empty($squadInput)) {
            return null;
        }

        $validMemberIds = ClubMember::query()
            ->where('club_id', $clubId)
            ->where('member_type', 'player')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $validLookup = array_flip($validMemberIds);

        $starters = collect($squadInput['starters'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => isset($validLookup[$id]))
            ->unique()
            ->values()
            ->all();

        $starterLookup = array_flip($starters);

        $substitutes = collect($squadInput['substitutes'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => isset($validLookup[$id]) && ! isset($starterLookup[$id]))
            ->unique()
            ->values()
            ->all();

        $rawCaptainId = $squadInput['captain_id'] ?? null;
        $captainId = is_numeric($rawCaptainId) ? (int) $rawCaptainId : null;
        if ($captainId !== null && ! isset($starterLookup[$captainId])) {
            $captainId = null;
        }

        if ($starters === [] && $substitutes === [] && $captainId === null) {
            return null;
        }

        return [
            'starters' => $starters,
            'substitutes' => $substitutes,
            'captain_id' => $captainId,
        ];
    }

    private function syncLiveTiming(array $data, ?LeagueMatch $existing = null): array
    {
        if ($data['status'] !== 'live') {
            if ($data['status'] === 'finished') {
                $data['match_phase'] = 'finished';
                $data['period_started_at'] = null;
            }
            return $data;
        }

        $inputMinute = isset($data['minute']) ? (int) $data['minute'] : null;
        $currentMinute = $existing?->currentMinute();

        // Keep halftime paused if still in halftime and minute wasn't changed
        if ($existing && $existing->match_phase === 'halftime' && ($inputMinute === null || $inputMinute === 45)) {
            $data['match_phase'] = 'halftime';
            $data['period_started_at'] = null;
            $data['minute'] = 45;
            return $data;
        }

        // Re-anchor period_started_at when newly live, missing timer, or minute was manually updated
        $needsReanchor = ! $existing
            || $existing->status !== 'live'
            || ! $existing->period_started_at
            || ($inputMinute !== null && $inputMinute !== $currentMinute);

        if ($needsReanchor) {
            $minute = max(1, $inputMinute ?? 1);
            $data['minute'] = $minute;
            if ($minute >= 46) {
                $data['match_phase'] = 'second_half';
                $data['period_started_at'] = now()->subMinutes($minute - 46);
            } else {
                $data['match_phase'] = 'first_half';
                $data['period_started_at'] = now()->subMinutes($minute - 1);
            }
        }

        return $data;
    }
}
