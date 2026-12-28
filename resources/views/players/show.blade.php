@extends('layouts.app')

@section('title', $player->displayName() . ' — ' . __('messages.site_short'))
@section('meta_description', $player->displayName() . ' • ' . ($player->role ?? '') . ($player->club ? ' • ' . $player->club->translate('name') : ''))
@section('canonical', route('players.show', $player))
@section('og_type', 'profile')
@if ($player->photoUrl())
@section('og_image', $player->photoUrl())
@endif

@push('meta')
    @php
        $playerJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Person',
                    'name' => $player->name,
                    'alternateName' => $player->name_en,
                    'url' => route('players.show', $player),
                    'image' => $player->photoUrl(),
                    'jobTitle' => $player->displayRoleEn() ?: ($player->role ?: 'لاعب كرة قدم'),
                    'nationality' => $player->nationality,
                    'birthDate' => $player->birth_date?->format('Y-m-d'),
                    'memberOf' => $player->club ? [
                        '@type' => 'SportsTeam',
                        'name' => $player->club->translate('name'),
                        'url' => route('clubs.show', ['slug' => $player->club->slug]),
                    ] : null,
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_values(array_filter([
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('messages.nav.home'), 'item' => route('home')],
                        $player->club ? ['@type' => 'ListItem', 'position' => 2, 'name' => $player->club->translate('name'), 'item' => route('clubs.show', ['slug' => $player->club->slug])] : null,
                        ['@type' => 'ListItem', 'position' => $player->club ? 3 : 2, 'name' => $player->name, 'item' => route('players.show', $player)],
                    ])),
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($playerJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        @if ($player->club)
            <a href="{{ route('clubs.show', ['slug' => $player->club->slug]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
                <span>→</span>
                <span>{{ $player->club->translate('name') }}</span>
            </a>
        @else
            <a href="{{ route('clubs.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
                <span>→</span>
                <span>{{ __('messages.nav.clubs') }}</span>
            </a>
        @endif
        <x-admin-edit-link :href="route('admin.members.edit', $player)" />
    </div>

    <!-- Player Header -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col items-center gap-4 text-center sm:flex-row sm:text-start">
                @if ($player->photoUrl())
                    <img src="{{ $player->photoUrl() }}" alt="{{ $player->name }}" width="96" height="96"
                        style="width: 96px; height: 96px;"
                        class="h-24 w-24 shrink-0 rounded-2xl object-cover object-top border border-slate-200 shadow-xs">
                @else
                    <x-player-avatar :name="$player->name" class="h-24 w-24 rounded-2xl shadow-xs" icon-class="h-12 w-12" />
                @endif

                <div>
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        @if ($player->squad_number)
                            <span class="rounded-lg bg-red-600 px-2.5 py-0.5 font-mono text-xs font-extrabold text-white">#{{ $player->squad_number }}</span>
                        @endif
                        @php $roleCode = $player->displayRoleCode(); @endphp
                        @if ($player->role)
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700">
                                <span>{{ $player->role }}</span>
                                @if ($roleCode)
                                    <span dir="ltr" class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-black text-slate-800">{{ $roleCode }}</span>
                                @endif
                            </span>
                        @elseif ($roleCode)
                            <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-black text-slate-800" dir="ltr">{{ $roleCode }}</span>
                        @endif
                        @if ($player->nationality)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                @if ($player->nationalityFlag())
                                    <span class="text-sm leading-none">{{ $player->nationalityFlag() }}</span>
                                @endif
                                <span>{{ $player->nationality }}</span>
                            </span>
                        @endif
                        @if ($player->age() !== null)
                            <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                <span>العمر: {{ $player->age() }} سنة</span>
                            </span>
                        @endif
                        @if ($player->market_value)
                            <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                <span>القيمة التسويقية: {{ $player->market_value }}</span>
                            </span>
                        @endif
                    </div>
                    <h1 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">{{ $player->displayName() }}</h1>
                    @if ($player->displayName() !== $player->name)
                        <p class="mt-0.5 text-sm font-semibold text-slate-500">{{ $player->name }}</p>
                    @elseif ($player->name_en)
                        <p class="mt-0.5 text-sm font-semibold text-slate-500" dir="ltr">{{ $player->name_en }}</p>
                    @endif
                    @if ($player->club)
                        <a href="{{ route('clubs.show', ['slug' => $player->club->slug]) }}" class="mt-2 inline-flex items-center gap-2 text-sm font-bold text-slate-700 hover:text-red-700">
                            <x-club-badge :club="$player->club" size="sm" />
                            <span>{{ $player->club->translate('name') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @php
        $hasCompetitionTabs = ! empty($competitionTabs);
        $panels = $hasCompetitionTabs ? $competitionTabs : [[
            'key' => 'all',
            'label' => 'كل المسابقات',
            'season_stats' => $seasonStats,
            'career_stats' => $careerStats,
            'by_season' => $bySeason,
            'appearances' => $appearances,
        ]];
    @endphp

    @if ($hasCompetitionTabs)
        <div class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="إحصائيات اللاعب حسب المسابقة">
            @foreach ($panels as $idx => $panel)
                <button
                    type="button"
                    role="tab"
                    data-player-stats-tab="{{ $panel['key'] }}"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    class="rounded-full px-4 py-2 text-xs font-bold transition {{ $idx === 0 ? 'bg-slate-900 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
                >
                    {{ $panel['label'] }}
                </button>
            @endforeach
        </div>
    @endif

    @foreach ($panels as $idx => $panel)
        <div data-player-stats-panel="{{ $panel['key'] }}" class="{{ $idx === 0 ? '' : 'hidden' }}">
            <!-- Season & Career Stats -->
            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach ([
                    ['title' => "إحصائيات الموسم ({$currentSeason})", 'badge' => $hasCompetitionTabs ? $panel['label'] : 'الموسم الحالي', 'badgeClass' => 'bg-red-50 text-red-700', 'stats' => $panel['season_stats']],
                    ['title' => $hasCompetitionTabs && $panel['key'] !== 'all' ? 'إحصائيات المسيرة — ' . $panel['label'] : 'إحصائيات المسيرة في الرابطة', 'badge' => 'المسيرة الكاملة', 'badgeClass' => 'bg-slate-100 text-slate-700', 'stats' => $panel['career_stats']],
                ] as $card)
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div class="mb-5 flex items-center justify-between gap-2">
                            <h2 class="text-lg font-extrabold text-slate-900">{{ $card['title'] }}</h2>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $card['badgeClass'] }}">{{ $card['badge'] }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                                <p class="text-2xl font-black text-slate-900">{{ $card['stats']['matches_played'] }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">مباريات</p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                                <p class="text-2xl font-black text-red-700">{{ $card['stats']['goals'] }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">أهداف</p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                                <p class="text-2xl font-black text-emerald-700">{{ $card['stats']['starts'] }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">أساسي</p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                                <p class="text-2xl font-black text-amber-600">{{ $card['stats']['sub_appearances'] }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">دخول كبديل</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-4 py-2.5 text-xs text-slate-700">
                            <span>⏱️ دقائق اللعب: <strong class="text-slate-900">{{ $card['stats']['minutes_played'] }}</strong></span>
                            <span>🎯 تمريرات حاسمة: <strong class="text-emerald-700">{{ $card['stats']['assists'] ?? 0 }}</strong></span>
                            <span>🟨 بطاقات صفراء: <strong class="text-slate-900">{{ $card['stats']['yellow_cards'] }}</strong></span>
                            <span>🟥 بطاقات حمراء: <strong class="text-slate-900">{{ $card['stats']['red_cards'] }}</strong></span>
                            <span>⭐ رجل المباراة: <strong class="text-slate-900">{{ $card['stats']['motm'] }}</strong></span>
                        </div>
                    </section>
                @endforeach
            </div>

            <!-- Season Breakdown -->
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">سجل المواسم</h2>
                @if ($panel['by_season']->isEmpty())
                    <p class="py-4 text-center text-sm text-slate-500">لا توجد مشاركات مسجلة لهذا اللاعب في هذه المسابقة بعد.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-right text-sm">
                            <thead class="border-b border-slate-200 text-xs font-bold text-slate-600">
                                <tr>
                                    <th class="py-2.5 px-3">الموسم</th>
                                    <th class="py-2.5 px-3 text-center">لعب</th>
                                    <th class="py-2.5 px-3 text-center">أساسي</th>
                                    <th class="py-2.5 px-3 text-center">بديل</th>
                                    <th class="py-2.5 px-3 text-center">دقائق</th>
                                    <th class="py-2.5 px-3 text-center">أهداف</th>
                                    <th class="py-2.5 px-3 text-center">تمريرات</th>
                                    <th class="py-2.5 px-3 text-center">🟨</th>
                                    <th class="py-2.5 px-3 text-center">🟥</th>
                                    <th class="py-2.5 px-3 text-center">⭐</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($panel['by_season'] as $row)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-2.5 px-3 font-mono font-bold text-slate-900" dir="ltr">{{ $row['season'] }}</td>
                                        <td class="py-2.5 px-3 text-center font-bold">{{ $row['matches_played'] }}</td>
                                        <td class="py-2.5 px-3 text-center">{{ $row['starts'] }}</td>
                                        <td class="py-2.5 px-3 text-center">{{ $row['sub_appearances'] }}</td>
                                        <td class="py-2.5 px-3 text-center font-mono text-xs text-slate-700" dir="ltr">{{ $row['minutes_played'] }}'</td>
                                        <td class="py-2.5 px-3 text-center font-bold text-red-700">{{ $row['goals'] }}</td>
                                        <td class="py-2.5 px-3 text-center font-bold text-emerald-700">{{ $row['assists'] ?? 0 }}</td>
                                        <td class="py-2.5 px-3 text-center">{{ $row['yellow_cards'] }}</td>
                                        <td class="py-2.5 px-3 text-center">{{ $row['red_cards'] }}</td>
                                        <td class="py-2.5 px-3 text-center">{{ $row['motm'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <!-- Recent Appearances -->
            @if ($panel['appearances']->isNotEmpty())
                <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="mb-4 text-lg font-extrabold text-slate-900">آخر المباريات</h2>
                    <div class="space-y-3">
                        @foreach ($panel['appearances']->take(15) as $item)
                            @php $m = $item['match']; @endphp
                            <a href="{{ route('matches.show', $m) }}"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-sm transition hover:border-red-200 hover:bg-red-50/30">
                                <div class="flex items-center gap-3">
                                    <span class="rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-bold text-white" dir="ltr">
                                        {{ $m->home_score }} - {{ $m->away_score }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-900">
                                            {{ $m->homeClub->translate('name') }} × {{ $m->awayClub->translate('name') }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            @if (! $m->isLigue1())
                                                <span class="font-bold text-amber-800">{{ $m->competitionShortLabel() }}</span> •
                                            @endif
                                            {{ $m->season }} • {{ __('messages.results.round_label', ['round' => $m->round]) }} • {{ $m->kickoff_at->locale('ar')->translatedFormat('j F Y') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-full px-2.5 py-0.5 font-bold {{ $item['started'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $item['started'] ? 'أساسي' : 'بديل' }}
                                    </span>
                                    <span class="rounded-full bg-slate-200/80 px-2.5 py-0.5 font-mono font-bold text-slate-800" dir="ltr">
                                        ⏱ {{ $item['minutes'] }}'
                                    </span>
                                    @if ($item['goals'] > 0)
                                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 font-bold text-red-800">
                                            ⚽ {{ $item['goals'] }}
                                        </span>
                                    @endif
                                    @if (($item['assists'] ?? 0) > 0)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">
                                            🎯 {{ $item['assists'] }}
                                        </span>
                                    @endif
                                    @if ($item['motm'])
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-900">
                                            ⭐ رجل المباراة
                                        </span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endforeach

    @if ($hasCompetitionTabs)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tabs = document.querySelectorAll('[data-player-stats-tab]');
                const panels = document.querySelectorAll('[data-player-stats-panel]');
                if (!tabs.length || !panels.length) return;

                tabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        const key = tab.getAttribute('data-player-stats-tab');
                        tabs.forEach((btn) => {
                            const active = btn === tab;
                            btn.setAttribute('aria-selected', active ? 'true' : 'false');
                            btn.className = active
                                ? 'rounded-full px-4 py-2 text-xs font-bold transition bg-slate-900 text-white shadow-xs'
                                : 'rounded-full px-4 py-2 text-xs font-bold transition border border-slate-200 bg-white text-slate-700 hover:bg-slate-100';
                        });
                        panels.forEach((panel) => {
                            panel.classList.toggle('hidden', panel.getAttribute('data-player-stats-panel') !== key);
                        });
                    });
                });
            });
        </script>
    @endif

    @if ($player->newsArticles->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">أخبار اللاعب</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($player->newsArticles as $article)
                    <a href="{{ route('news.show', ['slug' => $article->slug]) }}"
                        class="group flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5 transition hover:border-red-200 hover:bg-red-50/30">
                        @if ($article->thumbnailUrl())
                            <img
                                src="{{ $article->thumbnailUrl() }}"
                                alt="{{ $article->translate('title') }}"
                                loading="lazy"
                                decoding="async"
                                class="h-16 w-20 shrink-0 rounded-lg border border-slate-200 object-cover"
                            >
                        @endif
                        <div class="min-w-0 flex-1">
                            <h3 class="line-clamp-2 text-sm font-bold leading-snug text-slate-900 group-hover:text-red-700">
                                {{ $article->translate('title') }}
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $article->published_at->locale('ar')->translatedFormat('j F Y') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
