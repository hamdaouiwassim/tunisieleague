<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeagueMatch extends Model
{
    use HasTranslations;

    public const COMPETITIONS = [
        'ligue_1' => [
            'label' => 'الرابطة المحترفة الأولى',
            'short' => 'الرابطة 1',
            'slug' => 'tunisian-ligue-1',
        ],
        'caf_champions_league' => [
            'label' => 'دوري أبطال أفريقيا',
            'short' => 'دوري أبطال أفريقيا',
            'slug' => 'caf-champions-league',
        ],
        'caf_confederation_cup' => [
            'label' => 'كأس الكونفدرالية الأفريقية',
            'short' => 'كأس الكونفدرالية',
            'slug' => 'caf-confederation-cup',
        ],
        'tunisian_cup' => [
            'label' => 'كأس تونس',
            'short' => 'كأس تونس',
            'slug' => 'tunisian-cup',
        ],
    ];

    public const FORMATIONS = [
        '4-3-3',
        '4-2-3-1',
        '4-4-2',
        '3-5-2',
        '3-4-3',
        '4-1-4-1',
        '5-3-2',
        '5-4-1',
        '4-3-1-2',
    ];

    protected $fillable = [
        'slug',
        'competition',
        'season',
        'round',
        'home_club_id',
        'away_club_id',
        'home_score',
        'away_score',
        'status',
        'match_phase',
        'minute',
        'first_half_added_time',
        'added_time',
        'auto_finish',
        'scorers_synced',
        'period_started_at',
        'venue',
        'scorers',
        'stats',
        'home_formation',
        'away_formation',
        'home_squad',
        'away_squad',
        'man_of_the_match',
        'man_of_the_match_club_id',
        'kickoff_at',
    ];

    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'minute' => 'integer',
            'first_half_added_time' => 'integer',
            'added_time' => 'integer',
            'auto_finish' => 'boolean',
            'scorers_synced' => 'boolean',
            'period_started_at' => 'datetime',
            'venue' => 'array',
            'scorers' => 'array',
            'stats' => 'array',
            'home_squad' => 'array',
            'away_squad' => 'array',
            'kickoff_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (LeagueMatch $match): void {
            $shouldRegenerate = blank($match->slug)
                || ($match->isDirty(['competition', 'home_club_id', 'away_club_id', 'round', 'season']) && ! $match->isDirty('slug'));

            if ($shouldRegenerate && $match->home_club_id && $match->away_club_id) {
                $match->slug = static::generateSlug(
                    (int) $match->home_club_id,
                    (int) $match->away_club_id,
                    (int) ($match->round ?? 1),
                    (string) ($match->season ?: SiteSetting::currentSeason()),
                    $match->id,
                    (string) ($match->competition ?: 'ligue_1')
                );
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $match = $this->where('slug', $value)->first();
        if ($match) {
            return $match;
        }

        if (ctype_digit((string) $value)) {
            return $this->where('id', (int) $value)->first();
        }

        return null;
    }

    public static function generateSlug(
        int $homeClubId,
        int $awayClubId,
        int $round,
        string $season,
        ?int $ignoreId = null,
        string $competition = 'ligue_1'
    ): string {
        $homeShort = (string) (Club::whereKey($homeClubId)->value('short_name') ?: "club-{$homeClubId}");
        $awayShort = (string) (Club::whereKey($awayClubId)->value('short_name') ?: "club-{$awayClubId}");

        $cleanPart = static fn (string $value): string => trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $value), '-');

        $homePart = $cleanPart($homeShort) ?: "club-{$homeClubId}";
        $awayPart = $cleanPart($awayShort) ?: "club-{$awayClubId}";
        $seasonPart = $cleanPart($season) ?: 'season';
        $competitions = self::competitionsMap();
        $compPrefix = ($competition !== '' && $competition !== 'ligue_1')
            ? ($cleanPart($competitions[$competition]['slug'] ?? $competition) . '-')
            : '';

        $slug = "{$compPrefix}{$homePart}-vs-{$awayPart}-round-{$round}-{$seasonPart}";
        $base = $slug;
        $counter = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function homeClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'home_club_id');
    }

    public function awayClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'away_club_id');
    }

    public function manOfTheMatchClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'man_of_the_match_club_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'league_match_id')
            ->orderByDesc('minute')
            ->orderByRaw('COALESCE(added_minute, 0) DESC')
            ->orderByDesc('id');
    }

    /**
     * Compute the running scoreline ("H - A") immediately after each goal event.
     *
     * @return array<int, string>
     */
    public function runningScoreAfterGoals(): array
    {
        $events = $this->relationLoaded('events') ? $this->events : $this->events()->get();
        $chronological = $events->sortBy(
            fn ($e) => sprintf('%04d-%03d-%010d', (int) $e->minute, (int) ($e->added_minute ?? 0), (int) $e->id)
        );

        $home = 0;
        $away = 0;
        $scores = [];

        foreach ($chronological as $event) {
            if (! in_array($event->event_type, ['goal', 'own_goal', 'penalty_goal', 'disallowed_goal'], true)) {
                continue;
            }

            $isDisallowed = $event->event_type === 'disallowed_goal';
            $isOwnGoal = $event->event_type === 'own_goal';

            if ((int) $event->club_id === (int) $this->home_club_id) {
                if ($isOwnGoal) {
                    $away++;
                } else {
                    $home = $isDisallowed ? max(0, $home - 1) : $home + 1;
                }
            } elseif ((int) $event->club_id === (int) $this->away_club_id) {
                if ($isOwnGoal) {
                    $home++;
                } else {
                    $away = $isDisallowed ? max(0, $away - 1) : $away + 1;
                }
            } else {
                continue;
            }

            $scores[$event->id] = "{$home} - {$away}";
        }

        return $scores;
    }

    public function newsArticles(): HasMany
    {
        return $this->hasMany(NewsArticle::class, 'league_match_id')
            ->orderByDesc('published_at');
    }

    public function motmVotes(): HasMany
    {
        return $this->hasMany(MatchMotmVote::class, 'league_match_id');
    }

    public function isMotmVotingOpen(): bool
    {
        if ($this->status === 'live') {
            return (int) ($this->currentMinute() ?? 0) >= 70;
        }

        if ($this->status === 'finished' && $this->updated_at !== null) {
            return now()->lessThanOrEqualTo($this->updated_at->copy()->addMinutes(5));
        }

        return false;
    }

    /**
     * @return array{
     *   voting_open: bool,
     *   total_votes: int,
     *   user_vote_member_id: int|null,
     *   candidates: array<int, array<string, mixed>>
     * }
     */
    public function motmVotesSummary(?string $deviceId = null): array
    {
        $participatingIds = $this->participatingPlayerIds();
        $candidatesQuery = ClubMember::query()
            ->with('club')
            ->where('member_type', 'player');

        if ($participatingIds !== []) {
            $candidatesQuery->whereIn('id', $participatingIds);
        } else {
            $candidatesQuery->whereIn('club_id', [$this->home_club_id, $this->away_club_id]);
        }

        $candidates = $candidatesQuery->orderBy('club_id')->orderBy('sort_order')->get();

        $counts = $this->motmVotes()
            ->selectRaw('club_member_id, COUNT(*) as total')
            ->groupBy('club_member_id')
            ->pluck('total', 'club_member_id');

        $totalVotes = (int) $counts->sum();

        $userVoteMemberId = filled($deviceId)
            ? $this->motmVotes()
                ->where('device_id', $deviceId)
                ->value('club_member_id')
            : null;

        return [
            'voting_open' => $this->isMotmVotingOpen(),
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
                    'club_id' => $m->club_id,
                    'club_name' => $m->club?->translate('name', 'ar'),
                    'votes' => $votes,
                    'percentage' => $totalVotes > 0 ? (int) round(($votes / $totalVotes) * 100) : 0,
                ];
            })->sortByDesc('votes')->values()->all(),
        ];
    }

    public function hasLineups(): bool
    {
        return filled($this->home_formation)
            || filled($this->away_formation)
            || ! empty($this->home_squad['starters'])
            || ! empty($this->home_squad['substitutes'])
            || ! empty($this->home_squad['captain_id'])
            || ! empty($this->away_squad['starters'])
            || ! empty($this->away_squad['substitutes'])
            || ! empty($this->away_squad['captain_id']);
    }

    /**
     * IDs of players who actually participated in match minutes (starters + subbed-in players).
     * Returns empty array if no lineups have been set yet.
     *
     * @return array<int, int>
     */
    public function participatingPlayerIds(): array
    {
        $starterIds = collect([
            $this->home_squad['starters'] ?? [],
            $this->home_squad['captain_id'] ?? null,
            $this->away_squad['starters'] ?? [],
            $this->away_squad['captain_id'] ?? null,
        ])
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($starterIds === []) {
            return [];
        }

        $subIds = collect([
            $this->home_squad['substitutes'] ?? [],
            $this->away_squad['substitutes'] ?? [],
        ])
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($subIds === []) {
            return $starterIds;
        }

        $events = $this->relationLoaded('events') ? $this->events : $this->events()->get();
        $activeNames = [];
        foreach ($events as $event) {
            if ($event->event_type === 'substitution') {
                $raw = (string) ($event->player_name ?? '');
                if (preg_match('/دخول:\s*([^|]+)/u', $raw, $m)) {
                    $activeNames[trim($m[1])] = true;
                }
            } else {
                $pName = trim((string) ($event->player_name ?? ''));
                if ($pName !== '') {
                    $activeNames[$pName] = true;
                }
                $aName = trim((string) ($event->assist_player_name ?? ''));
                if ($aName !== '') {
                    $activeNames[$aName] = true;
                }
            }
        }

        if ($activeNames === []) {
            return $starterIds;
        }

        $subbedInIds = ClubMember::query()
            ->whereIn('id', $subIds)
            ->whereIn('name', array_keys($activeNames))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($starterIds, $subbedInIds)));
    }

    /**
     * @return array<int, int>
     */
    public function squadMemberIds(): array
    {
        return collect([
            $this->home_squad['starters'] ?? [],
            $this->home_squad['substitutes'] ?? [],
            $this->home_squad['captain_id'] ?? null,
            $this->away_squad['starters'] ?? [],
            $this->away_squad['substitutes'] ?? [],
            $this->away_squad['captain_id'] ?? null,
        ])
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function currentMinute(): ?int
    {
        if ($this->status !== 'live') {
            return $this->minute;
        }

        if ($this->match_phase === 'halftime') {
            return 45;
        }

        if ($this->period_started_at) {
            $elapsedMinutes = max(0, (int) floor($this->period_started_at->diffInSeconds(now()) / 60));

            if ($this->match_phase === 'second_half') {
                return 46 + $elapsedMinutes;
            }

            return 1 + $elapsedMinutes;
        }

        return $this->minute ?? 1;
    }

    public function finishMinute(): int
    {
        return 90 + ($this->added_time ?? 0);
    }

    public function autoStartIfKickoffReached(): bool
    {
        if (
            $this->status !== 'scheduled'
            || ! $this->kickoff_at
            || $this->kickoff_at->isFuture()
        ) {
            return false;
        }

        $this->update([
            'status' => 'live',
            'match_phase' => 'first_half',
            'period_started_at' => $this->kickoff_at,
            'minute' => 1,
            'home_score' => $this->home_score ?? 0,
            'away_score' => $this->away_score ?? 0,
        ]);

        return true;
    }

    public function autoFinishIfElapsed(): bool
    {
        $this->autoStartIfKickoffReached();

        if (
            $this->status !== 'live'
            || ! $this->auto_finish
            || $this->match_phase !== 'second_half'
            || ! $this->period_started_at
        ) {
            return false;
        }

        $minute = $this->currentMinute();
        $finishMinute = $this->finishMinute();

        if ($minute !== null && $minute >= $finishMinute) {
            $this->update([
                'status' => 'finished',
                'match_phase' => 'finished',
                'period_started_at' => null,
                'minute' => $finishMinute,
                'home_score' => $this->home_score ?? 0,
                'away_score' => $this->away_score ?? 0,
            ]);

            $this->syncScorersToLeaderboard();

            return true;
        }

        return false;
    }

    public function syncScorersToLeaderboard(): void
    {
        if ($this->status !== 'finished' || $this->scorers_synced || ! $this->isLigue1()) {
            return;
        }

        $counts = [];
        foreach ($this->scorers ?? [] as $scorer) {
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
                ? $this->away_club_id
                : $this->home_club_id;

            $key = "{$clubId}|{$playerName}";
            if (! isset($counts[$key])) {
                $counts[$key] = [
                    'club_id' => $clubId,
                    'player_name' => $playerName,
                    'goals' => 0,
                ];
            }
            $counts[$key]['goals']++;
        }

        foreach ($counts as $entry) {
            $record = LeagueScorer::firstOrCreate(
                [
                    'season' => $this->season,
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

            $record->increment('goals', $entry['goals']);
            $record->increment('matches_played', 1);
        }

        $this->forceFill(['scorers_synced' => true])->saveQuietly();
    }

    public static function autoStartDueMatches(): void
    {
        $matches = static::query()
            ->where('status', 'scheduled')
            ->whereNotNull('kickoff_at')
            ->where('kickoff_at', '<=', now())
            ->get();

        foreach ($matches as $match) {
            $match->autoStartIfKickoffReached();
        }
    }

    public static function autoFinishElapsedMatches(): void
    {
        static::autoStartDueMatches();

        $matches = static::query()
            ->where('status', 'live')
            ->where('auto_finish', true)
            ->where('match_phase', 'second_half')
            ->whereNotNull('period_started_at')
            ->get();

        foreach ($matches as $match) {
            $match->autoFinishIfElapsed();
        }
    }

    /**
     * Matches kicking off today, ordered with live matches first.
     */
    public function scopeOrderByUpcomingFirst($query)
    {
        return $query
            ->orderByRaw("CASE WHEN status = 'live' THEN 0 WHEN status = 'scheduled' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE WHEN status IN ('live', 'scheduled') THEN kickoff_at END ASC")
            ->orderByDesc('kickoff_at')
            ->orderByDesc('round');
    }

    public static function todayMatches()
    {
        return static::query()
            ->with(['homeClub', 'awayClub'])
            ->whereDate('kickoff_at', today())
            ->orderByRaw("CASE WHEN status = 'live' THEN 0 WHEN status = 'scheduled' THEN 1 ELSE 2 END")
            ->orderBy('kickoff_at')
            ->get();
    }

    /**
     * Matches scheduled or played within the 7-day window starting today.
     */
    public static function thisWeekMatches()
    {
        return static::query()
            ->with(['homeClub', 'awayClub'])
            ->whereBetween('kickoff_at', [now()->startOfDay(), now()->copy()->addDays(6)->endOfDay()])
            ->orderByUpcomingFirst()
            ->get();
    }

    /**
     * Active or next upcoming round (the lowest round that still has non-finished matches).
     */
    public static function competitionsMap(bool $onlyActive = false): array
    {
        return Competition::catalog($onlyActive);
    }

    public function competitionModel(): BelongsTo
    {
        return $this->belongsTo(Competition::class, 'competition', 'key');
    }

    public function isLigue1(): bool
    {
        return ($this->competition ?: 'ligue_1') === 'ligue_1';
    }

    public function competitionLabel(): string
    {
        $key = $this->competition ?: 'ligue_1';
        $competitions = self::competitionsMap();

        return $competitions[$key]['label'] ?? $competitions['ligue_1']['label'] ?? self::COMPETITIONS['ligue_1']['label'];
    }

    public function competitionShortLabel(): string
    {
        $key = $this->competition ?: 'ligue_1';
        $competitions = self::competitionsMap();

        return $competitions[$key]['short'] ?? $competitions['ligue_1']['short'] ?? self::COMPETITIONS['ligue_1']['short'];
    }

    public static function competitionKeyFromSlug(string $slug): ?string
    {
        foreach (self::competitionsMap() as $key => $meta) {
            if ($meta['slug'] === $slug || $key === $slug) {
                return $key;
            }
        }

        return null;
    }

    public function scopeLigue1($query)
    {
        $standingKeys = array_keys(array_filter(
            self::competitionsMap(),
            fn (array $meta) => (bool) ($meta['affects_standings'] ?? false)
        ));

        if ($standingKeys === []) {
            $standingKeys = ['ligue_1'];
        }

        return $query->where(function ($q) use ($standingKeys) {
            $q->whereIn('competition', $standingKeys)
                ->orWhereNull('competition');
        });
    }

    public static function currentRound(): ?int
    {
        $round = static::query()
            ->ligue1()
            ->where('status', '!=', 'finished')
            ->min('round');

        return $round !== null ? (int) $round : null;
    }

    /**
     * Matches belonging to the current/upcoming round.
     */
    public static function currentRoundMatches(?int $round = null)
    {
        $round ??= static::currentRound();

        if ($round === null) {
            return collect();
        }

        return static::query()
            ->with(['homeClub', 'awayClub'])
            ->ligue1()
            ->where('round', $round)
            ->orderByUpcomingFirst()
            ->get();
    }

    /**
     * Highest round number that has finished matches (preferring a fully completed round).
     */
    public static function lastFinishedRound(): ?int
    {
        $completedRound = static::query()
            ->ligue1()
            ->select('round')
            ->groupBy('round')
            ->havingRaw("SUM(CASE WHEN status != 'finished' THEN 1 ELSE 0 END) = 0")
            ->orderByDesc('round')
            ->value('round');

        if ($completedRound !== null) {
            return (int) $completedRound;
        }

        $anyFinishedRound = static::query()
            ->ligue1()
            ->where('status', 'finished')
            ->max('round');

        return $anyFinishedRound !== null ? (int) $anyFinishedRound : null;
    }

    /**
     * Matches belonging to the last finished round.
     */
    public static function lastRoundMatches(?int $round = null)
    {
        $round ??= static::lastFinishedRound();

        if ($round === null) {
            return collect();
        }

        return static::query()
            ->with(['homeClub', 'awayClub'])
            ->ligue1()
            ->where('round', $round)
            ->orderByUpcomingFirst()
            ->get();
    }
}
