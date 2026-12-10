@extends('layouts.app')

@section('title', __('messages.results.title') . ' — ' . __('messages.site_short'))
@section('meta_description', __('messages.results.subtitle'))
@section('og_type', 'website')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ __('messages.results.title') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('messages.results.subtitle') }}</p>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('results.index') }}" class="mb-6 flex flex-wrap items-center gap-3">
        <select
            name="round"
            onchange="this.form.submit()"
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
                    $url = route('results.index', array_filter([
                        'round' => $round,
                        'status' => $st === 'all' ? null : $st,
                    ]));
                @endphp
                <a
                    href="{{ $url }}"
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
            <x-match-section
                :title="__('messages.results.today_matches')"
                :matches="$todayMatches"
                :empty-message="__('messages.results.empty_today')"
                accent="red"
            />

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
        </div>
    @endif

    <!-- Full Standings Table -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.home.standings_title') }} — موسم {{ \App\Models\SiteSetting::currentSeason() }}</h2>
            <x-admin-edit-link :href="route('admin.standings.edit')" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ __('messages.league_name') }} — {{ __('messages.home.standings_title') }}</caption>
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th scope="col" class="py-3 px-2 text-start">{{ __('messages.results.standings.pos') }}</th>
                        <th scope="col" class="py-3 px-2 text-start">{{ __('messages.results.standings.club') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.played') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.won') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.drawn') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.lost') }}</th>
                        <th scope="col" class="py-3 px-2 text-center hidden sm:table-cell">{{ __('messages.results.standings.gf') }}</th>
                        <th scope="col" class="py-3 px-2 text-center hidden sm:table-cell">{{ __('messages.results.standings.ga') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.gd') }}</th>
                        <th scope="col" class="py-3 px-2 text-center">{{ __('messages.results.standings.pts') }}</th>
                        <th scope="col" class="py-3 px-2 text-end hidden md:table-cell">{{ __('messages.results.standings.form') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($standings as $row)
                        @php
                            $pos = $row['position'];
                            $zoneClass = $pos <= 2
                                ? 'bg-emerald-100 text-emerald-800'
                                : ($pos === 3 ? 'bg-sky-100 text-sky-800' : ($pos >= 13 ? 'bg-red-100 text-red-800' : 'text-slate-700'));
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-2 font-bold">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded text-xs {{ $zoneClass }}">
                                    {{ $pos }}
                                </span>
                            </td>
                            <td class="py-3 px-2">
                                <a href="{{ route('clubs.show', ['slug' => $row['club']->slug]) }}" class="flex items-center gap-2.5 font-semibold text-slate-900 hover:text-red-700">
                                    <x-club-badge :club="$row['club']" size="sm" />
                                    <span>
                                        <span class="sm:hidden">{{ $row['club']->short_name }}</span>
                                        <span class="hidden sm:inline">{{ $row['club']->translate('name') }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="py-3 px-2 text-center text-slate-700">{{ $row['played'] }}</td>
                            <td class="py-3 px-2 text-center text-slate-700">{{ $row['won'] }}</td>
                            <td class="py-3 px-2 text-center text-slate-700">{{ $row['drawn'] }}</td>
                            <td class="py-3 px-2 text-center text-slate-700">{{ $row['lost'] }}</td>
                            <td class="py-3 px-2 text-center text-slate-600 hidden sm:table-cell">{{ $row['gf'] }}</td>
                            <td class="py-3 px-2 text-center text-slate-600 hidden sm:table-cell">{{ $row['ga'] }}</td>
                            <td class="py-3 px-2 text-center font-medium text-slate-700" dir="ltr">
                                {{ $row['gd'] > 0 ? '+' . $row['gd'] : $row['gd'] }}
                            </td>
                            <td class="py-3 px-2 text-center font-extrabold text-slate-900">{{ $row['points'] }}</td>
                            <td class="py-3 px-2 text-end hidden md:table-cell">
                                <div class="inline-flex items-center gap-1" dir="ltr">
                                    @foreach ($row['form'] as $f)
                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded text-[10px] font-bold {{ $f === 'W' ? 'bg-emerald-500 text-white' : ($f === 'D' ? 'bg-slate-300 text-slate-800' : 'bg-red-500 text-white') }}">
                                            {{ $f }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap gap-4 border-t border-slate-100 pt-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-emerald-100 border border-emerald-300"></span>
                {{ __('messages.results.standings.legend_cl') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-sky-100 border border-sky-300"></span>
                {{ __('messages.results.standings.legend_cc') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-red-100 border border-red-300"></span>
                {{ __('messages.results.standings.legend_rel') }}
            </span>
        </div>
    </section>
@endsection
