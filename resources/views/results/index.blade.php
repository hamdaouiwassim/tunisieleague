@extends('layouts.app')

@php
    $allCompetitions = \App\Models\LeagueMatch::competitionsMap();
    $activeCompetitions = \App\Models\LeagueMatch::competitionsMap(onlyActive: true);
    $compLabel = $competition ? ($allCompetitions[$competition]['label'] ?? null) : null;
    $canonicalUrl = $competition
        ? route('competitions.show', ['competitionSlug' => $allCompetitions[$competition]['slug'] ?? 'tunisian-ligue-1'])
        : route('results.index');
    $pageTitle = $compLabel ? $compLabel . ' — ' . __('messages.results.title') : __('messages.results.title');
@endphp

@section('title', $pageTitle . ' — ' . __('messages.site_short'))
@section('meta_description', $compLabel ? $compLabel . ' • ' . __('messages.results.subtitle') : __('messages.results.subtitle'))
@section('canonical', $canonicalUrl)
@if ($round !== null || ($status !== '' && $status !== 'all'))
@section('robots', 'noindex, follow')
@endif
@section('og_type', 'website')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $compLabel ?? __('messages.results.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.results.subtitle') }}</p>
            @if ($competition && isset($allCompetitions[$competition]))
                @php
                    $compInfo = $allCompetitions[$competition];
                    $infoBadges = array_filter([
                        $compInfo['format_label'] ?? null,
                        ! empty($compInfo['teams_count']) ? $compInfo['teams_count'] . ' فريق' : null,
                        ! empty($compInfo['groups_count']) ? $compInfo['groups_count'] . ' مجموعات' : null,
                        ! empty($compInfo['qualifiers_per_group']) ? 'يتأهل ' . $compInfo['qualifiers_per_group'] . ' من كل مجموعة' : null,
                        isset($compInfo['home_and_away']) ? ($compInfo['home_and_away'] ? 'ذهاب وإياب' : 'مباراة واحدة') : null,
                    ]);
                @endphp
                @if (! empty($infoBadges))
                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        @foreach ($infoBadges as $badge)
                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $badge }}</span>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
        <a href="{{ route('standings.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-800 shadow-xs transition hover:border-red-600 hover:text-red-700">
            {{ __('messages.home.standings_title') }}
        </a>
    </div>

    <!-- Competition Tabs -->
    <div class="mb-4 flex flex-wrap gap-2">
        <a
            href="{{ route('results.index') }}"
            class="rounded-full px-4 py-1.5 text-xs font-bold transition {{ empty($competition) ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
        >
            كل المسابقات
        </a>
        @foreach ($activeCompetitions as $compKey => $compMeta)
            <a
                href="{{ route('competitions.show', ['competitionSlug' => $compMeta['slug']]) }}"
                class="rounded-full px-4 py-1.5 text-xs font-bold transition {{ ($competition ?? null) === $compKey ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
            >
                {{ $compMeta['label'] }}
            </a>
        @endforeach
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ $canonicalUrl }}" class="mb-6 flex flex-wrap items-center gap-3">
        <select
            name="round"
            onchange="if (!this.value) { this.disabled = true; } this.form.submit();"
            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-800 focus:border-red-600 focus:outline-none"
        >
            <option value="">{{ __('messages.results.all_rounds') }}</option>
            @foreach ($rounds as $r)
                <option value="{{ $r }}" @selected($round === $r)>
                    {{ __('messages.results.round_label', ['round' => $r]) }}
                </option>
            @endforeach
        </select>

        <div class="flex flex-wrap gap-2">
            @foreach (['all', 'live', 'finished', 'scheduled'] as $st)
                @php
                    $activeStatus = $status ?: 'all';
                    $params = array_filter([
                        'round' => $round,
                        'status' => $st === 'all' ? null : $st,
                    ]);
                    $url = $competition
                        ? route('competitions.show', array_merge(['competitionSlug' => $allCompetitions[$competition]['slug'] ?? 'tunisian-ligue-1'], $params))
                        : route('results.index', $params);
                @endphp
                <a
                    href="{{ $url }}"
                    rel="nofollow"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $activeStatus === $st ? 'bg-red-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
                >
                    {{ $st === 'all' ? __('messages.results.all_statuses') : __('messages.results.status.' . $st) }}
                </a>
            @endforeach
        </div>
    </form>

    <!-- Matches -->
    @if ($isFiltered)
        @if ($matches->isEmpty())
            <div class="mb-10 rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.results.empty') }}
            </div>
        @else
            <div class="mb-10 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($matches as $match)
                    <x-match-card :match="$match" />
                @endforeach
            </div>
        @endif
    @else
        <div class="mb-10">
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
                :badge-url="$currentRound ? route('rounds.show', ['round' => $currentRound, 'season' => \App\Models\SiteSetting::currentSeason()]) : null"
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
                :badge-url="$lastRound ? route('rounds.show', ['round' => $lastRound, 'season' => \App\Models\SiteSetting::currentSeason()]) : null"
                :matches="$lastRoundMatches"
                :empty-message="__('messages.results.empty_last_round')"
            />
        </div>
    @endif

    @if (! empty($competitionNews) && $competitionNews->isNotEmpty())
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">أخبار {{ $compLabel }}</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($competitionNews as $article)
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
