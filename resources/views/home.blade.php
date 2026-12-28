@extends('layouts.app')

@section('title', __('messages.site_name'))
@section('meta_description', __('messages.tagline'))
@section('og_type', 'website')
@if ($featuredNews?->thumbnailUrl())
@section('og_image', $featuredNews->thumbnailUrl())
@endif

@push('meta')
    @php
        $homeJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    'name' => __('messages.site_short'),
                    'alternateName' => __('messages.site_name'),
                    'url' => route('home'),
                    'inLanguage' => 'ar',
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => route('news.index') . '?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                [
                    '@type' => 'SportsOrganization',
                    'name' => __('messages.league_name'),
                    'url' => route('home'),
                    'logo' => asset('images/logo.png'),
                    'sport' => 'Football',
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <!-- Hero Featured News + Mini Standings -->
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            @if ($featuredNews)
                <article class="relative overflow-hidden rounded-2xl bg-slate-900 text-white shadow-md">
                    @if ($featuredNews->thumbnailUrl())
                        <img src="{{ $featuredNews->thumbnailUrl() }}" alt="{{ $featuredNews->translate('title') }}"
                            class="absolute inset-0 h-full w-full object-cover opacity-80">
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-900/45 to-red-900/20"></div>
                    <div class="relative p-6 sm:p-8 lg:p-10">
                        <div class="mb-4 flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-red-600 px-3 py-1 font-bold uppercase tracking-wide text-white">
                                {{ __('messages.home.featured_story') }}
                            </span>
                            <span class="rounded-full bg-white/10 px-3 py-1 font-medium text-slate-200">
                                {{ __('messages.news.categories.' . $featuredNews->category) }}
                            </span>
                            @if ($featuredNews->club)
                                <span class="rounded-full bg-white/10 px-3 py-1 font-medium text-slate-200">
                                    {{ $featuredNews->club->translate('name') }}
                                </span>
                            @endif
                        </div>

                        <h1 class="text-2xl font-extrabold leading-tight sm:text-3xl lg:text-4xl">
                            <a href="{{ route('news.show', ['slug' => $featuredNews->slug]) }}" class="hover:underline">
                                {{ $featuredNews->translate('title') }}
                            </a>
                        </h1>

                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                            {{ $featuredNews->translate('excerpt') }}
                        </p>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-300">
                            <div class="flex flex-wrap items-center gap-4">
                                <span>{{ __('messages.news.by_author', ['author' => $featuredNews->author_name]) }}</span>
                                <span>•</span>
                                <span>{{ $featuredNews->published_at->diffForHumans() }}</span>
                                <span>•</span>
                                <span>{{ __('messages.news.min_read', ['min' => $featuredNews->reading_minutes]) }}</span>
                            </div>
                            <x-article-edit-link :article="$featuredNews" variant="dark" />
                        </div>
                    </div>
                </article>
            @endif

            <!-- Latest News Grid -->
            <div class="mt-8">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.home.latest_news') }}</h2>
                    <a href="{{ route('news.index') }}" class="text-sm font-semibold text-red-700 hover:underline">
                        {{ __('messages.home.view_all_news') }}
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($latestNews as $article)
                        <article
                            class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition hover:border-slate-300">
                            <div>
                                @if ($article->thumbnailUrl())
                                    <a href="{{ route('news.show', ['slug' => $article->slug]) }}" class="block">
                                        <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->translate('title') }}"
                                            loading="lazy" decoding="async"
                                            class="h-40 w-full object-cover">
                                    </a>
                                @endif
                                <div class="p-5 pb-0">
                                    <div class="mb-2.5 flex items-center justify-between gap-2 text-xs">
                                        <span class="rounded-md bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700">
                                            {{ __('messages.news.categories.' . $article->category) }}
                                        </span>
                                        <span class="text-slate-400">{{ $article->published_at->diffForHumans() }}</span>
                                    </div>
                                    <h3 class="text-base font-bold leading-snug text-slate-900">
                                        <a href="{{ route('news.show', ['slug' => $article->slug]) }}"
                                            class="hover:text-red-700">
                                            {{ $article->translate('title') }}
                                        </a>
                                    </h3>
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                        {{ $article->translate('excerpt') }}
                                    </p>
                                </div>
                            </div>
                            <div
                                class="m-5 mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                                <span>{{ $article->club?->translate('name') ?? __('messages.league_name') }}</span>
                                <div class="flex items-center gap-2">
                                    <span>{{ __('messages.news.min_read', ['min' => $article->reading_minutes]) }}</span>
                                    <x-article-edit-link :article="$article" />
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sidebar: Mini Standings -->
        <aside class="lg:col-span-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('messages.home.standings_title') }}</h2>
                    <div class="flex items-center gap-2">
                        <x-admin-edit-link :href="route('admin.standings.edit')" />
                        <a href="{{ route('standings.index') }}" class="text-xs font-semibold text-red-700 hover:underline">
                            {{ __('messages.home.full_table') }}
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="py-2 text-start font-semibold">{{ __('messages.results.standings.pos') }}</th>
                                <th class="py-2 text-start font-semibold">{{ __('messages.results.standings.club') }}</th>
                                <th class="py-2 text-center font-semibold">{{ __('messages.results.standings.played') }}
                                </th>
                                <th class="py-2 text-center font-semibold">{{ __('messages.results.standings.gd') }}</th>
                                <th class="py-2 text-end font-semibold">{{ __('messages.results.standings.pts') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($standings as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 font-bold text-slate-700">
                                        <span
                                            class="inline-flex h-5 w-5 items-center justify-center rounded text-[11px] {{ $row['position'] <= 2 ? 'bg-emerald-100 text-emerald-800' : ($row['position'] === 3 ? 'bg-sky-100 text-sky-800' : 'text-slate-600') }}">
                                            {{ $row['position'] }}
                                        </span>
                                    </td>
                                    <td class="py-2.5">
                                        <a href="{{ route('clubs.show', ['slug' => $row['club']->slug]) }}"
                                            class="flex items-center gap-2 font-semibold text-slate-900 hover:text-red-700">
                                            <x-club-badge :club="$row['club']" size="sm" />
                                            <span class="truncate max-w-[9rem]">
                                                <span class="sm:hidden">{{ $row['club']->short_name }}</span>
                                                <span class="hidden sm:inline">{{ $row['club']->translate('name') }}</span>
                                            </span>
                                            @if (!empty($row['is_live']))
                                                <span class="h-1.5 w-1.5 shrink-0 animate-pulse rounded-full bg-red-600" title="مباراة جارية"></span>
                                            @endif
                                        </a>
                                    </td>
                                    <td class="py-2.5 text-center text-slate-600">{{ $row['played'] }}</td>
                                    <td class="py-2.5 text-center text-slate-600" dir="ltr">
                                        {{ $row['gd'] > 0 ? '+' . $row['gd'] : $row['gd'] }}</td>
                                    <td class="py-2.5 text-end font-extrabold text-slate-900">{{ $row['points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Scorers Widget -->
            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('messages.home.top_scorers') }}</h2>
                    <div class="flex items-center gap-2">
                        <x-admin-edit-link :href="route('admin.scorers.index')" />
                        <a href="{{ route('scorers.index') }}" class="text-xs font-semibold text-red-700 hover:underline">
                            {{ __('messages.home.all_scorers') }}
                        </a>
                    </div>
                </div>
                <div class="space-y-3">
                    @foreach ($topScorers as $index => $scorer)
                        <div
                            class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5 last:border-b-0 last:pb-0">
                            <div class="flex items-center gap-2.5 truncate">
                                <span
                                    class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-[11px] font-bold {{ $index === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $index + 1 }}
                                </span>
                                @if ($scorer->photoUrl())
                                    <img src="{{ $scorer->photoUrl() }}" alt="{{ $scorer->displayPlayerName() }}" class="h-6 w-6 shrink-0 rounded-full object-cover object-top border border-slate-200">
                                @else
                                    <x-club-badge :club="$scorer->club" size="sm" />
                                @endif
                                <div class="truncate">
                                    <p class="truncate text-xs font-bold text-slate-900">{{ $scorer->displayPlayerName() }}</p>
                                    <p class="truncate text-[11px] text-slate-500">
                                        <span class="sm:hidden">{{ $scorer->club->short_name }}</span>
                                        <span class="hidden sm:inline">{{ $scorer->club->translate('name') }}</span>
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-xs font-extrabold text-red-700">
                                {{ $scorer->goals }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </section>

    <!-- International News Corner -->
    @if ($internationalNews->isNotEmpty())
        <section class="mt-10 rounded-2xl bg-slate-900 p-6 text-white shadow-sm sm:p-7">
            <div class="mb-5 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-red-500"></span>
                    <h2 class="text-xl font-extrabold text-white">{{ __('messages.home.international_corner') }}</h2>
                </div>
                <a href="{{ route('news.index', ['category' => 'international']) }}"
                    class="text-xs font-semibold text-red-400 hover:text-red-300 hover:underline">
                    {{ __('messages.home.view_all_international') }}
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($internationalNews as $intl)
                    <article
                        class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-800 bg-slate-800/70 transition hover:border-slate-700">
                        <div>
                            @if ($intl->thumbnailUrl())
                                <a href="{{ route('news.show', ['slug' => $intl->slug]) }}" class="block">
                                    <img src="{{ $intl->thumbnailUrl() }}" alt="{{ $intl->translate('title') }}"
                                        class="h-36 w-full object-cover">
                                </a>
                            @endif
                            <div class="p-4 pb-0">
                                <span
                                    class="text-[11px] font-semibold text-red-400">{{ $intl->published_at->diffForHumans() }}</span>
                                <h3 class="mt-1.5 text-sm font-bold leading-snug text-white">
                                    <a href="{{ route('news.show', ['slug' => $intl->slug]) }}" class="hover:text-red-300">
                                        {{ $intl->translate('title') }}
                                    </a>
                                </h3>
                                <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-300">
                                    {{ $intl->translate('excerpt') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between p-4 pt-3 text-[11px] text-slate-400">
                            <span>{{ __('messages.news.min_read', ['min' => $intl->reading_minutes]) }}</span>
                            <x-article-edit-link :article="$intl" variant="dark" />
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Matchday Results & Fixtures -->
    <section class="mt-10">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.home.matchday_results') }}</h2>
            <a href="{{ route('results.index') }}" class="text-sm font-semibold text-red-700 hover:underline">
                {{ __('messages.home.view_all_results') }}
            </a>
        </div>

        @if ($todayMatches->isNotEmpty())
            <x-match-section
                :title="__('messages.results.today_matches')"
                :matches="$todayMatches"
                :empty-message="__('messages.results.empty_today')"
                accent="red"
            />
        @endif

        <x-match-section
            :title="__('messages.results.current_round_matches')"
            :badge="$currentRound ? __('messages.results.round_label', ['round' => $currentRound]) : null"
            :matches="$currentRoundMatches"
            :empty-message="__('messages.results.empty_current_round')"
            accent="red"
        />

        <x-match-section
            :title="__('messages.results.this_week_matches')"
            :matches="$thisWeekMatches"
            :empty-message="__('messages.results.empty_this_week')"
            accent="emerald"
        />

        <x-match-section
            :title="__('messages.results.last_round_matches')"
            :badge="$lastRound ? __('messages.results.round_label', ['round' => $lastRound]) : null"
            :matches="$lastRoundMatches"
            :empty-message="__('messages.results.empty_last_round')"
        />
    </section>

    <!-- Latest Transfers -->
    <section class="mt-10">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.home.latest_transfers') }}</h2>
            <a href="{{ route('transfers.index') }}" class="text-sm font-semibold text-red-700 hover:underline">
                {{ __('messages.home.view_all_transfers') }}
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($transfers as $transfer)
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                        <span
                            class="rounded-full px-2.5 py-0.5 font-semibold {{ $transfer->status === 'official' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ __('messages.transfers.status.' . $transfer->status) }}
                        </span>
                        <span class="font-medium text-slate-500">
                            {{ __('messages.transfers.types.' . $transfer->transfer_type) }} •
                            {{ $transfer->translate('fee_display') }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-2 py-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $transfer->translate('player_name') }}</h3>
                            <p class="text-xs text-slate-500">{{ __('messages.transfers.positions.' . $transfer->position) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <span>{{ $transfer->fromClubName() }}</span>
                            <span class="text-red-600 font-bold">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                            <span class="text-slate-900">{{ $transfer->toClubName() }}</span>
                            <x-admin-edit-link :href="route('admin.transfers.edit', $transfer)" />
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection