@extends('layouts.app')

@php
    $homeName = $match->homeClub->translate('name');
    $awayName = $match->awayClub->translate('name');
    $scoreText = $match->status === 'scheduled' ? 'vs' : "{$match->home_score} - {$match->away_score}";
    $matchTitle = "{$homeName} {$scoreText} {$awayName}";
@endphp

@section('title', $matchTitle . ' — ' . __('messages.site_short'))
@section('meta_description', $matchTitle . ' • ' . __('messages.results.round_label', ['round' => $match->round]) . ' • ' . $match->translate('venue'))
@section('canonical', route('matches.show', $match))
@section('og_type', 'article')
@section('og_title', $matchTitle)

@push('meta')
    @php
        $matchUrl = route('matches.show', $match);
        $matchDescription = $matchTitle . ' • ' . __('messages.results.round_label', ['round' => $match->round]) . ' • ' . ($match->translate('venue') ?: __('messages.league_name'));
        $homeTeamLd = [
            '@type' => 'SportsTeam',
            'name' => $homeName,
            'url' => route('clubs.show', ['slug' => $match->homeClub->slug]),
        ];
        $awayTeamLd = [
            '@type' => 'SportsTeam',
            'name' => $awayName,
            'url' => route('clubs.show', ['slug' => $match->awayClub->slug]),
        ];
        $matchImages = array_values(array_unique(array_filter([
            $match->homeClub->logoUrl(),
            $match->awayClub->logoUrl(),
            asset('images/og-default.png'),
        ])));
        $matchJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'SportsEvent',
                    'name' => $matchTitle,
                    'description' => $matchDescription,
                    'url' => $matchUrl,
                    'image' => $matchImages,
                    'startDate' => $match->kickoff_at->toIso8601String(),
                    'endDate' => $match->kickoff_at->copy()->addMinutes(110)->toIso8601String(),
                    'eventStatus' => 'https://schema.org/EventScheduled',
                    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                    'sport' => 'Football',
                    'location' => [
                        '@type' => 'StadiumOrArena',
                        'name' => $match->translate('venue') ?: __('messages.league_name'),
                        'address' => [
                            '@type' => 'PostalAddress',
                            'addressLocality' => $match->homeClub->translate('city') ?: 'تونس',
                            'addressCountry' => 'TN',
                        ],
                    ],
                    'organizer' => [
                        '@type' => 'SportsOrganization',
                        'name' => __('messages.league_name'),
                        'url' => route('home'),
                    ],
                    'performer' => [$homeTeamLd, $awayTeamLd],
                    'homeTeam' => $homeTeamLd,
                    'awayTeam' => $awayTeamLd,
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => $matchUrl,
                        'price' => '0',
                        'priceCurrency' => 'TND',
                        'availability' => 'https://schema.org/InStock',
                        'validFrom' => $match->kickoff_at->copy()->subDays(7)->toIso8601String(),
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('messages.nav.home'), 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => __('messages.nav.results'), 'item' => route('results.index')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => "{$homeName} × {$awayName}", 'item' => $matchUrl],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($matchJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('results.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
            <span>→</span>
            <span>{{ __('messages.results.back_to_results') }}</span>
        </a>
        <x-admin-edit-link :href="route('admin.matches.edit', $match)" />
    </div>

    <!-- Match Header -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 class="sr-only">{{ $homeName }} × {{ $awayName }} — {{ __('messages.results.round_label', ['round' => $match->round]) }}</h1>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span class="font-bold text-slate-700">
                {{ $match->competitionLabel() }} •
                <a href="{{ route('rounds.show', ['round' => $match->round, 'season' => $match->season ?: \App\Models\SiteSetting::currentSeason()]) }}" class="text-red-700 hover:underline">
                    {{ __('messages.results.round_label', ['round' => $match->round]) }}
                </a>
            </span>
            <div class="flex items-center gap-3">
                <span>{{ $match->kickoff_at->locale('ar')->translatedFormat('j F Y، H:i') }}</span>
                @if ($match->status === 'live')
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 font-bold text-red-700">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-red-600"></span>
                        <span
                            data-live-clock
                            data-status="{{ $match->status }}"
                            data-phase="{{ $match->match_phase }}"
                            data-started-at="{{ $match->period_started_at?->toIso8601String() }}"
                            data-server-now="{{ now()->toIso8601String() }}"
                            data-first-half-added-time="{{ $match->first_half_added_time ?? 0 }}"
                            data-added-time="{{ $match->added_time ?? 0 }}"
                            data-auto-finish="{{ $match->auto_finish ? 'true' : 'false' }}"
                            data-show-seconds="true"
                        >
                            @if ($match->match_phase === 'halftime')
                                {{ __('messages.results.status.halftime') }} (45')
                            @else
                                {{ __('messages.results.status.live') }} {{ $match->currentMinute() }}'
                            @endif
                        </span>
                    </span>
                @elseif ($match->status === 'finished')
                    <span class="rounded-full bg-slate-100 px-3 py-1 font-bold text-slate-700">
                        {{ __('messages.results.status.finished') }}
                    </span>
                @else
                    <span class="rounded-full bg-emerald-50 px-3 py-1 font-bold text-emerald-700">
                        {{ __('messages.results.status.scheduled') }}
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4 py-2">
            <a href="{{ route('clubs.show', ['slug' => $match->homeClub->slug]) }}" class="flex flex-col items-center gap-2 text-center hover:text-red-700 sm:flex-row sm:justify-end sm:text-end">
                <span class="text-base font-extrabold text-slate-900 sm:text-xl">
                    <span class="sm:hidden">{{ $match->homeClub->short_name }}</span>
                    <span class="hidden sm:inline">{{ $homeName }}</span>
                </span>
                <x-club-badge :club="$match->homeClub" size="lg" />
            </a>

            <div id="match-scoreline" class="min-w-[6.5rem] rounded-2xl bg-slate-900 px-5 py-3 text-center font-mono text-2xl font-black text-white sm:text-3xl">
                @if ($match->status === 'finished' || $match->status === 'live')
                    <span class="inline-flex items-center gap-2"><span>{{ $match->home_score }}</span><span>-</span><span>{{ $match->away_score }}</span></span>
                @else
                    vs
                @endif
            </div>

            <a href="{{ route('clubs.show', ['slug' => $match->awayClub->slug]) }}" class="flex flex-col-reverse items-center gap-2 text-center hover:text-red-700 sm:flex-row sm:justify-start sm:text-start">
                <x-club-badge :club="$match->awayClub" size="lg" />
                <span class="text-base font-extrabold text-slate-900 sm:text-xl">
                    <span class="sm:hidden">{{ $match->awayClub->short_name }}</span>
                    <span class="hidden sm:inline">{{ $awayName }}</span>
                </span>
            </a>
        </div>

        <p class="mt-4 text-center text-xs text-slate-500">{{ $match->translate('venue') }}</p>

        @if (! empty($match->scorers))
            <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <div class="space-y-1.5 text-xs">
                    <h2 class="font-bold text-slate-700">{{ $homeName }} — {{ __('messages.results.scorers') }}</h2>
                    @foreach (collect($match->scorers)->where('team', 'home') as $s)
                        @php $pName = is_array($s['player']) ? ($s['player']['ar'] ?? '') : $s['player']; @endphp
                        <p class="text-slate-600">⚽ {{ $pName }} <span dir="ltr" class="inline-block font-bold text-red-700">({{ $s['minute'] }}{{ !empty($s['added_minute']) ? ' + ' . $s['added_minute'] : '' }}')</span></p>
                    @endforeach
                </div>
                <div class="space-y-1.5 text-xs sm:text-end">
                    <h2 class="font-bold text-slate-700">{{ $awayName }} — {{ __('messages.results.scorers') }}</h2>
                    @foreach (collect($match->scorers)->where('team', 'away') as $s)
                        @php $pName = is_array($s['player']) ? ($s['player']['ar'] ?? '') : $s['player']; @endphp
                        <p class="text-slate-600">⚽ {{ $pName }} <span dir="ltr" class="inline-block font-bold text-red-700">({{ $s['minute'] }}{{ !empty($s['added_minute']) ? ' + ' . $s['added_minute'] : '' }}')</span></p>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($match->man_of_the_match)
            <div class="mt-5 flex items-center justify-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm">
                <span class="text-lg">⭐</span>
                <span class="font-bold text-amber-900">رجل المباراة:</span>
                @if ($match->manOfTheMatchClub)
                    <x-club-badge :club="$match->manOfTheMatchClub" size="sm" />
                @endif
                <span class="font-extrabold text-slate-900">{{ $match->man_of_the_match }}</span>
            </div>
        @endif
    </section>

    @if ($match->status === 'scheduled' && ! empty($preMatchComparison))
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8" id="pre-match-comparison">
            <div class="mb-5 flex items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-slate-900 sm:text-xl">مقارنة الفريقين قبل المباراة</h2>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">الترتيب وآخر 5 مباريات</span>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ([
                    'home' => ['club' => $match->homeClub, 'data' => $preMatchComparison['home'] ?? []],
                    'away' => ['club' => $match->awayClub, 'data' => $preMatchComparison['away'] ?? []],
                ] as $side => $item)
                    @php
                        $cData = $item['data'];
                        $lastFive = $cData['last_five'] ?? [];
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3">
                            <a href="{{ route('clubs.show', ['slug' => $item['club']->slug]) }}" class="flex items-center gap-2.5 hover:text-red-700">
                                <x-club-badge :club="$item['club']" size="sm" />
                                <span class="text-sm font-extrabold text-slate-900">{{ $cData['name'] ?? $item['club']->translate('name') }}</span>
                            </a>
                            <div class="text-end">
                                @if (! empty($cData['position']))
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-900 px-3 py-1 text-xs font-extrabold text-white">
                                        <span>المركز #{{ $cData['position'] }}</span>
                                        <span class="text-slate-300">•</span>
                                        <span>{{ $cData['points'] ?? 0 }} ن</span>
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-200 px-3 py-1 text-[11px] font-bold text-slate-600">خارج ترتيب الرابطة</span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-bold text-slate-700">سلسلة آخر 5 مباريات:</p>
                            @if (empty($lastFive))
                                <p class="text-xs text-slate-500">لا توجد مباريات منتهية مسجلة لهذا النادي بعد.</p>
                            @else
                                <div class="mb-3 flex flex-wrap items-center gap-1.5">
                                    @foreach ($lastFive as $g)
                                        @php
                                            $pillClass = match ($g['result']) {
                                                'W' => 'bg-emerald-600 text-white',
                                                'L' => 'bg-red-600 text-white',
                                                default => 'bg-amber-500 text-white',
                                            };
                                        @endphp
                                        <a href="{{ route('matches.show', ['match' => $g['slug']]) }}"
                                            title="{{ $g['score'] }} - {{ $g['opponent_name'] }} ({{ $g['is_home'] ? 'Home' : 'Away' }})"
                                            dir="ltr"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg font-mono text-xs font-extrabold shadow-2xs transition hover:opacity-85 {{ $pillClass }}">
                                            {{ $g['result'] }}
                                        </a>
                                    @endforeach
                                </div>

                                <div class="space-y-1.5">
                                    @foreach ($lastFive as $g)
                                        <a href="{{ route('matches.show', ['match' => $g['slug']]) }}"
                                            class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs transition hover:border-red-200">
                                            <span class="flex min-w-0 items-center gap-2 font-semibold text-slate-700">
                                                <span dir="ltr" class="shrink-0 rounded px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $g['is_home'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                                    {{ $g['is_home'] ? 'Home' : 'Away' }}
                                                </span>
                                                <span class="truncate">{{ $g['opponent_name'] }}</span>
                                            </span>
                                            <span dir="ltr" class="shrink-0 font-mono font-extrabold text-slate-900">{{ $g['score'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @php
                $homeStats = $preMatchComparison['home']['stats'] ?? [];
                $awayStats = $preMatchComparison['away']['stats'] ?? [];
                $chartMetrics = [
                    ['key' => 'points', 'label' => 'النقاط', 'suffix' => ''],
                    ['key' => 'won', 'label' => 'إجمالي الفوز (W)', 'suffix' => ''],
                    ['key' => 'drawn', 'label' => 'إجمالي التعادل (D)', 'suffix' => ''],
                    ['key' => 'lost', 'label' => 'إجمالي الخسارة (L)', 'suffix' => ''],
                    ['key' => 'goals_for', 'label' => 'الأهداف المسجلة', 'suffix' => ''],
                    ['key' => 'goals_against', 'label' => 'الأهداف المستقبلة', 'suffix' => ''],
                    ['key' => 'home_won', 'label' => 'فوز على ملعبه (Home)', 'suffix' => ''],
                    ['key' => 'away_won', 'label' => 'فوز خارج ملعبه (Away)', 'suffix' => ''],
                    ['key' => 'clean_sheets', 'label' => 'شباك نظيفة', 'suffix' => ''],
                    ['key' => 'win_rate', 'label' => 'نسبة الفوز', 'suffix' => '%'],
                ];
            @endphp

            <div class="mt-6 border-t border-slate-200 pt-6" id="pre-match-charts">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-slate-900">مقارنة الإحصائيات والرسوم البيانية</h3>
                    <div class="flex items-center gap-4 text-[11px] font-bold">
                        <span class="inline-flex items-center gap-1.5 text-red-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-600"></span>
                            <span>{{ $homeName }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-800"></span>
                            <span>{{ $awayName }}</span>
                        </span>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach ($chartMetrics as $metric)
                        @php
                            $hv = (int) ($homeStats[$metric['key']] ?? 0);
                            $av = (int) ($awayStats[$metric['key']] ?? 0);
                            $total = $hv + $av;
                            $homePct = $total > 0 ? round(($hv / $total) * 100) : 50;
                            $awayPct = $total > 0 ? 100 - $homePct : 50;
                        @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs font-bold">
                                <span dir="ltr" class="font-mono text-red-700">{{ $hv }}{{ $metric['suffix'] }}</span>
                                <span class="text-slate-600">{{ $metric['label'] }}</span>
                                <span dir="ltr" class="font-mono text-slate-900">{{ $av }}{{ $metric['suffix'] }}</span>
                            </div>
                            <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="bg-red-600 transition-all" style="width: {{ $homePct }}%"></div>
                                <div class="bg-slate-800 transition-all" style="width: {{ $awayPct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (session('success') || session('error'))
        <div class="mt-4 rounded-xl border px-4 py-3 text-xs font-bold {{ session('success') ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800' }}">
            {{ session('success') ?? session('error') }}
        </div>
    @endif

    @if (! empty($motmVotes) && ($motmVotes['voting_open'] || $motmVotes['total_votes'] > 0))
        @php
            $canVoteMotm = $motmVotes['voting_open'] && $motmVotes['user_vote_member_id'] === null;
            $topVoteCount = collect($motmVotes['candidates'])->max('votes') ?? 0;
        @endphp
        <section class="mt-6 rounded-2xl border border-amber-200 bg-white p-6 shadow-xs sm:p-8" id="motm-voting-section">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-lg">⭐</span>
                    <h2 class="text-lg font-extrabold text-slate-900">
                        {{ $canVoteMotm ? 'اختر رجل المباراة' : 'نتائج تصويت الجمهور — رجل المباراة' }}
                    </h2>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    @if ($motmVotes['voting_open'])
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">التصويت مفتوح</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-bold text-slate-600">التصويت مغلق</span>
                    @endif
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-900">
                        {{ $motmVotes['total_votes'] }} صوت
                    </span>
                </div>
            </div>

            @if ($canVoteMotm)
                @php
                    $motmCandidates = collect($motmVotes['candidates']);
                    $homeCandidatesCount = $motmCandidates->where('club_id', $match->home_club_id)->count();
                    $awayCandidatesCount = $motmCandidates->where('club_id', $match->away_club_id)->count();
                @endphp
                <p class="mb-3 text-xs text-slate-600">يمكنك التصويت مرة واحدة فقط ولا يمكن تغيير اختيارك بعد التصويت.</p>

                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="تصفية اللاعبين حسب النادي">
                        <button type="button"
                            data-motm-filter="all"
                            class="motm-club-tab rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-bold text-white transition">
                            الكل ({{ $motmCandidates->count() }})
                        </button>
                        @if ($homeCandidatesCount > 0)
                            <button type="button"
                                data-motm-filter="{{ $match->home_club_id }}"
                                class="motm-club-tab rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition">
                                {{ $match->homeClub?->translate('name') }} ({{ $homeCandidatesCount }})
                            </button>
                        @endif
                        @if ($awayCandidatesCount > 0)
                            <button type="button"
                                data-motm-filter="{{ $match->away_club_id }}"
                                class="motm-club-tab rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition">
                                {{ $match->awayClub?->translate('name') }} ({{ $awayCandidatesCount }})
                            </button>
                        @endif
                    </div>

                    <div class="relative w-full sm:w-56">
                        <input type="search"
                            id="motm-candidate-search"
                            placeholder="ابحث عن لاعب..."
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-amber-400 focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div id="motm-candidates-grid" class="grid max-h-[26rem] grid-cols-1 gap-2.5 overflow-y-auto pr-1 sm:grid-cols-2">
                    @foreach ($motmCandidates as $candidate)
                        <form method="POST"
                            action="{{ route('matches.motm-vote', $match) }}"
                            data-motm-card
                            data-motm-club="{{ $candidate['club_id'] }}"
                            data-motm-name="{{ mb_strtolower($candidate['name'] . ' ' . ($candidate['squad_number'] ?? '')) }}"
                            class="rounded-xl border border-slate-200 bg-slate-50 p-3 transition hover:border-amber-300 hover:bg-amber-50/40">
                            @csrf
                            <input type="hidden" name="club_member_id" value="{{ $candidate['id'] }}">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <x-player-avatar :photo-url="$candidate['photo_url']" :name="$candidate['name']" class="h-10 w-10 rounded-full" icon-class="h-5 w-5" />
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-extrabold text-slate-900">
                                            @if ($candidate['squad_number'])
                                                <span class="text-red-700">#{{ $candidate['squad_number'] }}</span>
                                            @endif
                                            {{ $candidate['name'] }}
                                        </p>
                                        <p class="truncate text-[11px] text-slate-500">{{ $candidate['club_name'] }} • {{ $candidate['votes'] }} صوت ({{ $candidate['percentage'] }}%)</p>
                                    </div>
                                </div>
                                <button type="submit" class="shrink-0 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-700 transition">
                                    تصويت
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
                <p id="motm-empty-filter" class="mt-3 hidden text-center text-xs text-slate-500">لا يوجد لاعب مطابق للبحث.</p>

                <script>
                    (() => {
                        const section = document.getElementById('motm-voting-section');
                        if (!section) return;
                        const tabs = section.querySelectorAll('.motm-club-tab');
                        const searchInput = document.getElementById('motm-candidate-search');
                        const cards = section.querySelectorAll('[data-motm-card]');
                        const emptyMsg = document.getElementById('motm-empty-filter');
                        let activeClub = 'all';

                        const applyFilters = () => {
                            const query = (searchInput?.value || '').trim().toLowerCase();
                            let visibleCount = 0;

                            cards.forEach((card) => {
                                const matchesClub = activeClub === 'all' || card.dataset.motmClub === activeClub;
                                const matchesQuery = !query || (card.dataset.motmName || '').includes(query);
                                const visible = matchesClub && matchesQuery;
                                card.classList.toggle('hidden', !visible);
                                if (visible) visibleCount++;
                            });

                            if (emptyMsg) {
                                emptyMsg.classList.toggle('hidden', visibleCount > 0);
                            }
                        };

                        tabs.forEach((tab) => {
                            tab.addEventListener('click', () => {
                                activeClub = tab.dataset.motmFilter || 'all';
                                tabs.forEach((t) => {
                                    const isActive = t === tab;
                                    t.classList.toggle('bg-slate-900', isActive);
                                    t.classList.toggle('text-white', isActive);
                                    t.classList.toggle('bg-slate-100', !isActive);
                                    t.classList.toggle('text-slate-700', !isActive);
                                });
                                applyFilters();
                            });
                        });

                        searchInput?.addEventListener('input', applyFilters);
                    })();
                </script>
            @else
                <div class="space-y-2.5">
                    @foreach (collect($motmVotes['candidates'])->filter(fn ($c) => $c['votes'] > 0)->take(5) as $candidate)
                        @php
                            $isUserChoice = $motmVotes['user_vote_member_id'] === $candidate['id'];
                            $isLeader = $topVoteCount > 0 && $candidate['votes'] === $topVoteCount;
                        @endphp
                        <div class="rounded-xl border {{ $isLeader ? 'border-amber-300 bg-amber-50/50' : 'border-slate-200 bg-slate-50' }} p-3">
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <x-player-avatar :photo-url="$candidate['photo_url']" :name="$candidate['name']" class="h-9 w-9 rounded-full" icon-class="h-5 w-5" />
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-extrabold text-slate-900">
                                            {{ $candidate['name'] }}
                                            @if ($isLeader)
                                                <span class="mr-1 rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-slate-900">🏆 المتصدر</span>
                                            @endif
                                            @if ($isUserChoice)
                                                <span class="mr-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">✓ اختيارك</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-[11px] text-slate-500">{{ $candidate['club_name'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-extrabold text-slate-900" dir="ltr">
                                    {{ $candidate['percentage'] }}% ({{ $candidate['votes'] }})
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full {{ $isLeader ? 'bg-amber-500' : 'bg-slate-700' }}" style="width: {{ $candidate['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($match->hasLineups())
        <!-- Match Squads & Formations -->
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="mb-4 text-xl font-extrabold text-slate-900 sm:mb-6">تشكيلة الفريقين</h2>

            <!-- Mobile Club Tabs -->
            <div class="mb-4 grid grid-cols-2 gap-2 lg:hidden" role="tablist" aria-label="تشكيلة الفريقين">
                <button
                    type="button"
                    role="tab"
                    data-squad-tab="home"
                    aria-selected="true"
                    class="flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white shadow-xs transition"
                >
                    <x-club-badge :club="$match->homeClub" size="sm" />
                    <span class="truncate">{{ $homeName }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    data-squad-tab="away"
                    aria-selected="false"
                    class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100"
                >
                    <x-club-badge :club="$match->awayClub" size="sm" />
                    <span class="truncate">{{ $awayName }}</span>
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach ([
                    'home' => ['club' => $match->homeClub, 'name' => $homeName, 'formation' => $match->home_formation, 'squad' => $match->home_squad ?? []],
                    'away' => ['club' => $match->awayClub, 'name' => $awayName, 'formation' => $match->away_formation, 'squad' => $match->away_squad ?? []],
                ] as $side => $team)
                    @php
                        $sortLineup = fn ($ids) => collect($ids)
                            ->map(fn ($id) => $squadMembers->get((int) $id))
                            ->filter()
                            ->sortBy(fn ($p) => sprintf('%02d-%04d-%s', $p->positionOrder(), $p->squad_number ?? 9999, $p->name))
                            ->values();
                        $starters = $sortLineup($team['squad']['starters'] ?? []);
                        $subs = $sortLineup($team['squad']['substitutes'] ?? []);
                        $captainId = (int) ($team['squad']['captain_id'] ?? 0);
                        $captain = $captainId ? $squadMembers->get($captainId) : null;
                    @endphp
                    <div
                        data-squad-panel="{{ $side }}"
                        class="{{ $side === 'away' ? 'hidden lg:block ' : '' }}rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4"
                    >
                        <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-2.5">
                                <x-club-badge :club="$team['club']" size="sm" />
                                <h3 class="text-sm font-extrabold text-slate-900">{{ $team['name'] }}</h3>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($captain)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                        <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-amber-400 text-[9px] font-black text-slate-900">C</span>
                                        {{ $captain->displayName() }}
                                    </span>
                                @endif
                                @if ($team['formation'])
                                    <span dir="ltr" class="rounded-full bg-slate-900 px-3 py-1 font-mono text-xs font-bold text-white">
                                        {{ $team['formation'] }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($starters->isNotEmpty())
                            <div>
                                <h4 class="mb-2 text-xs font-bold text-emerald-700">التشكيلة الأساسية</h4>
                                <ul class="space-y-1.5">
                                    @foreach ($starters as $player)
                                        <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                                            <span class="flex items-center gap-2 font-bold text-slate-900">
                                                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-900 font-mono text-[11px] font-bold text-white">
                                                    {{ $player->squad_number ?? '—' }}
                                                </span>
                                                <a href="{{ route('players.show', $player) }}" class="hover:text-red-700 hover:underline">{{ $player->displayName() }}</a>
                                                @if ($captainId === $player->id)
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-400 text-[10px] font-black text-slate-900" title="قائد الفريق">C</span>
                                                @endif
                                            </span>
                                            @if ($player->role)
                                                <span class="text-[11px] text-slate-500">{{ $player->role }}@if ($player->displayRoleCode()) <span dir="ltr" class="ms-1 inline-block rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-slate-700">{{ $player->displayRoleCode() }}</span>@endif</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($subs->isNotEmpty())
                            <div>
                                <h4 class="mb-2 text-xs font-bold text-amber-700">دكة البدلاء</h4>
                                <ul class="space-y-1.5">
                                    @foreach ($subs as $player)
                                        <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                            <span class="flex items-center gap-2 font-semibold text-slate-800">
                                                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded bg-slate-200 font-mono text-[10px] font-bold text-slate-700">
                                                    {{ $player->squad_number ?? '—' }}
                                                </span>
                                                <a href="{{ route('players.show', $player) }}" class="hover:text-red-700 hover:underline">{{ $player->displayName() }}</a>
                                                @if ($captainId === $player->id)
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-400 text-[10px] font-black text-slate-900" title="قائد الفريق">C</span>
                                                @endif
                                            </span>
                                            @if ($player->role)
                                                <span class="text-[11px] text-slate-500">{{ $player->role }}@if ($player->displayRoleCode()) <span dir="ltr" class="ms-1 inline-block rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-slate-700">{{ $player->displayRoleCode() }}</span>@endif</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($starters->isEmpty() && $subs->isEmpty())
                            <p class="py-2 text-center text-xs text-slate-500">لم يتم تحديد قائمة اللاعبين بعد.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const squadTabs = document.querySelectorAll('[data-squad-tab]');
                const squadPanels = document.querySelectorAll('[data-squad-panel]');
                if (!squadTabs.length || !squadPanels.length) return;

                const activeClass = 'flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white shadow-xs transition';
                const inactiveClass = 'flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100';

                squadTabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        const side = tab.getAttribute('data-squad-tab');
                        squadTabs.forEach((btn) => {
                            const active = btn === tab;
                            btn.setAttribute('aria-selected', active ? 'true' : 'false');
                            btn.className = active ? activeClass : inactiveClass;
                        });
                        squadPanels.forEach((panel) => {
                            const isTarget = panel.getAttribute('data-squad-panel') === side;
                            panel.classList.toggle('hidden', !isTarget);
                            panel.classList.toggle('lg:block', !isTarget);
                        });
                    });
                });
            });
        </script>
    @endif

    <!-- Live Commentary & Match Events Timeline -->
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-xl font-extrabold text-slate-900">التعليق المباشر وأحداث المباراة</h2>
            @if ($match->status === 'live')
                <span class="text-xs font-semibold text-red-700">تحديث تلقائي</span>
            @endif
        </div>

        @php
            $goalScores = $match->runningScoreAfterGoals();
        @endphp
        <div id="live-events-feed" class="space-y-3">
            @forelse ($match->events as $event)
                @php
                    $eventSide = $event->club_id
                        ? ((int) $event->club_id === (int) $match->home_club_id ? 'home' : ((int) $event->club_id === (int) $match->away_club_id ? 'away' : 'neutral'))
                        : 'neutral';
                    $rowJustify = match ($eventSide) {
                        'home' => 'justify-start',
                        'away' => 'justify-end',
                        default => 'justify-center',
                    };
                    $cardAccent = match ($eventSide) {
                        'home' => 'w-full sm:w-[80%] border-slate-200 border-s-4 border-s-red-600 bg-slate-50',
                        'away' => 'w-full sm:w-[80%] border-slate-200 border-e-4 border-e-slate-700 bg-slate-50',
                        default => 'w-full sm:w-[86%] border-slate-200 bg-slate-100/70',
                    };
                @endphp
                <div class="flex {{ $rowJustify }}" data-event-side="{{ $eventSide }}">
                    <div class="flex items-start gap-3 rounded-xl border p-3.5 text-sm {{ $cardAccent }} {{ $eventSide === 'away' ? 'flex-row-reverse text-end' : '' }}">
                        <span dir="ltr" class="inline-flex h-8 min-w-[2.75rem] shrink-0 items-center justify-center rounded-lg bg-slate-900 px-2 font-mono text-xs font-bold text-white">
                            {{ $event->displayMinute() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-1.5 text-xs font-bold text-slate-900 {{ $eventSide === 'away' ? 'justify-end' : '' }}">
                                <span>{{ $event->typeIcon() }} {{ $event->typeLabel() }}</span>
                                @if ($event->club)
                                    <span class="text-slate-500">• {{ $event->club->translate('name') }}</span>
                                @endif
                                @if ($event->player_name)
                                    <span class="text-red-700">({{ $event->player_name }})</span>
                                @endif
                                @if ($event->assist_player_name)
                                    <span class="text-slate-600">• تمريرة حاسمة: {{ $event->assist_player_name }}</span>
                                @endif
                                @if (isset($goalScores[$event->id]))
                                    <span dir="ltr" class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-extrabold text-emerald-900">{{ $goalScores[$event->id] }}</span>
                                @endif
                            </p>
                            @if (filled($event->description))
                                <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $event->description }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p id="no-events-msg" class="py-4 text-center text-sm text-slate-500">لا توجد أحداث أو تعليقات مسجلة لهذه المباراة بعد.</p>
            @endforelse
        </div>
    </section>

    @if ($match->status === 'live')
        <script>
            (function () {
                const feed = document.getElementById('live-events-feed');
                const scoreBox = document.getElementById('match-scoreline');
                const clockEl = document.querySelector('[data-live-clock]');
                if (!feed) return;

                const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));

                setInterval(async () => {
                    try {
                        const res = await fetch('{{ route('matches.events', $match) }}', { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();

                        if (clockEl) {
                            if (data.server_now && !Number.isNaN(Date.parse(data.server_now))) {
                                window.__serverOffsetMs = Date.parse(data.server_now) - Date.now();
                            }
                            clockEl.setAttribute('data-status', data.status || 'live');
                            clockEl.setAttribute('data-phase', data.match_phase || '');
                            clockEl.setAttribute('data-started-at', data.period_started_at || '');
                            clockEl.setAttribute('data-first-half-added-time', String(data.first_half_added_time ?? 0));
                            clockEl.setAttribute('data-added-time', String(data.added_time ?? 0));
                            clockEl.setAttribute('data-auto-finish', data.auto_finish ? 'true' : 'false');
                            if (typeof window.__updateLiveClocks === 'function') {
                                window.__updateLiveClocks();
                            }
                        }

                        if (scoreBox && data.home_score !== null && data.away_score !== null) {
                            scoreBox.textContent = `${data.home_score} - ${data.away_score}`;
                        }

                        if (Array.isArray(data.events) && data.events.length > 0) {
                            feed.innerHTML = data.events.map((ev) => {
                                const side = ev.side === 'home' ? 'home' : (ev.side === 'away' ? 'away' : 'neutral');
                                const rowJustify = side === 'home' ? 'justify-start' : (side === 'away' ? 'justify-end' : 'justify-center');
                                const cardAccent = side === 'home'
                                    ? 'w-full sm:w-[80%] border-slate-200 border-s-4 border-s-red-600 bg-slate-50'
                                    : (side === 'away'
                                        ? 'w-full sm:w-[80%] border-slate-200 border-e-4 border-e-slate-700 bg-slate-50 flex-row-reverse text-end'
                                        : 'w-full sm:w-[86%] border-slate-200 bg-slate-100/70');
                                const metaJustify = side === 'away' ? 'justify-end' : '';
                                return `
                                <div class="flex ${rowJustify}" data-event-side="${side}">
                                    <div class="flex items-start gap-3 rounded-xl border p-3.5 text-sm ${cardAccent}">
                                        <span dir="ltr" class="inline-flex h-8 min-w-[2.75rem] shrink-0 items-center justify-center rounded-lg bg-slate-900 px-2 font-mono text-xs font-bold text-white">${escapeHtml(ev.minute)}'</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="flex flex-wrap items-center gap-1.5 text-xs font-bold text-slate-900 ${metaJustify}">
                                                <span>${escapeHtml(ev.icon)} ${escapeHtml(ev.label)}</span>
                                                ${ev.club_name ? `<span class="text-slate-500">• ${escapeHtml(ev.club_name)}</span>` : ''}
                                                ${ev.player_name ? `<span class="text-red-700">(${escapeHtml(ev.player_name)})</span>` : ''}
                                                ${ev.assist_player_name ? `<span class="text-slate-600">• تمريرة حاسمة: ${escapeHtml(ev.assist_player_name)}</span>` : ''}
                                                ${ev.score_after ? `<span dir="ltr" class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-extrabold text-emerald-900">${escapeHtml(ev.score_after)}</span>` : ''}
                                            </p>
                                            ${ev.description ? `<p class="mt-1 text-sm leading-relaxed text-slate-700">${escapeHtml(ev.description)}</p>` : ''}
                                        </div>
                                    </div>
                                </div>`;
                            }).join('');
                        }
                    } catch (_) {}
                }, 15000);
            })();
        </script>
    @endif

    <!-- Match Statistics -->
    @php
        $statLabels = __('messages.results.stats_labels');
        $statTabs = [];
        if (! empty($match->stats)) {
            $hasFull = collect(array_keys($statLabels))->contains(fn ($k) => isset($match->stats[$k]));
            if ($hasFull) {
                $statTabs['full'] = ['label' => 'المباراة كاملة', 'data' => $match->stats];
            }
            if (! empty($match->stats['first_half'])) {
                $statTabs['first_half'] = ['label' => 'الشوط الأول', 'data' => $match->stats['first_half']];
            }
            if (! empty($match->stats['second_half'])) {
                $statTabs['second_half'] = ['label' => 'الشوط الثاني', 'data' => $match->stats['second_half']];
            }
        }
        $firstStatTab = array_key_first($statTabs);
    @endphp
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8" id="match-stats-section">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.results.match_stats') }}</h2>

            @if (count($statTabs) > 1)
                <div class="inline-flex rounded-xl bg-slate-100 p-1" role="tablist">
                    @foreach ($statTabs as $tabKey => $tab)
                        <button type="button" data-stats-tab="{{ $tabKey }}"
                            class="stats-tab-btn rounded-lg px-3 py-1.5 text-xs transition {{ $tabKey === $firstStatTab ? 'bg-white font-bold text-slate-900 shadow-xs' : 'font-semibold text-slate-600 hover:text-slate-900' }}">
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        @if (empty($statTabs))
            <p class="py-6 text-center text-sm text-slate-500">{{ __('messages.results.no_stats') }}</p>
        @else
            @foreach ($statTabs as $tabKey => $tab)
                <div data-stats-panel="{{ $tabKey }}" class="{{ $tabKey === $firstStatTab ? '' : 'hidden ' }}space-y-5">
                    @foreach ($statLabels as $key => $label)
                        @if (isset($tab['data'][$key]))
                            @php
                                $h = (int) ($tab['data'][$key]['home'] ?? 0);
                                $a = (int) ($tab['data'][$key]['away'] ?? 0);
                                $total = $h + $a;
                                $hPct = $total > 0 ? round(($h / $total) * 100) : 50;
                                $aPct = $total > 0 ? 100 - $hPct : 50;
                            @endphp
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-sm font-bold">
                                    <span class="text-slate-900">{{ $h }}{{ $key === 'possession' ? '%' : '' }}</span>
                                    <span class="text-xs font-semibold text-slate-600">{{ $label }}</span>
                                    <span class="text-slate-900">{{ $a }}{{ $key === 'possession' ? '%' : '' }}</span>
                                </div>
                                <div class="flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                                    <div class="bg-red-600 transition-all" style="width: {{ $hPct }}%"></div>
                                    <div class="bg-slate-800 transition-all" style="width: {{ $aPct }}%"></div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endforeach

            @if (count($statTabs) > 1)
                <script>
                    (function () {
                        const buttons = document.querySelectorAll('#match-stats-section .stats-tab-btn');
                        const panels = document.querySelectorAll('#match-stats-section [data-stats-panel]');
                        buttons.forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const target = btn.getAttribute('data-stats-tab');
                                buttons.forEach((b) => {
                                    const active = b === btn;
                                    b.classList.toggle('bg-white', active);
                                    b.classList.toggle('font-bold', active);
                                    b.classList.toggle('text-slate-900', active);
                                    b.classList.toggle('shadow-xs', active);
                                    b.classList.toggle('font-semibold', !active);
                                    b.classList.toggle('text-slate-600', !active);
                                });
                                panels.forEach((p) => {
                                    p.classList.toggle('hidden', p.getAttribute('data-stats-panel') !== target);
                                });
                            });
                        });
                    })();
                </script>
            @endif
        @endif
    </section>

    @if ($match->newsArticles->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
            <h2 class="mb-4 text-xl font-extrabold text-slate-900">تقارير المباراة</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($match->newsArticles as $report)
                    <a href="{{ route('news.show', ['slug' => $report->slug]) }}" class="group flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50 p-4 transition hover:border-red-200 hover:bg-red-50/40">
                        <div>
                            <h3 class="font-bold text-slate-900 group-hover:text-red-700">{{ $report->translate('title') }}</h3>
                            <p class="mt-1.5 line-clamp-2 text-xs text-slate-600">{{ $report->translate('excerpt') }}</p>
                        </div>
                        <p class="mt-3 text-[11px] font-medium text-slate-500">{{ $report->published_at->locale('ar')->translatedFormat('j F Y') }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
