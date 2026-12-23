@props(['match'])

@php
    $isLive = $match->status === 'live';
    $isFinished = $match->status === 'finished';
@endphp

<article class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-slate-300">
    <div class="mb-3 flex items-center justify-between gap-2 text-xs text-slate-500">
        <div class="flex flex-wrap items-center gap-1.5">
            @if (! $match->isLigue1())
                <a href="{{ route('competitions.show', ['competitionSlug' => \App\Models\LeagueMatch::competitionsMap()[$match->competition]['slug'] ?? 'tunisian-ligue-1']) }}" class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900 hover:bg-amber-200">
                    🏆 {{ $match->competitionShortLabel() }}
                </a>
            @endif
            <a href="{{ route('rounds.show', ['round' => $match->round, 'season' => $match->season ?: \App\Models\SiteSetting::currentSeason()]) }}" class="font-medium hover:text-red-700 hover:underline">{{ __('messages.results.round_label', ['round' => $match->round]) }}</a>
        </div>
        @if ($isLive)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 font-semibold text-red-700">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-red-600"></span>
                <span
                    data-live-clock
                    data-status="{{ $match->status }}"
                    data-phase="{{ $match->match_phase }}"
                    data-started-at="{{ $match->period_started_at?->toIso8601String() }}"
                    data-server-now="{{ now()->toIso8601String() }}"
                    data-first-half-added-time="{{ $match->first_half_added_time ?? 0 }}"
                    data-added-time="{{ $match->added_time ?? 0 }}"
                    data-auto-finish="{{ $match->auto_finish ? 'true' : 'false' }}"
                >
                    @if ($match->match_phase === 'halftime')
                        {{ __('messages.results.status.halftime') }} (45')
                    @else
                        {{ __('messages.results.status.live') }} {{ $match->currentMinute() }}'
                    @endif
                </span>
            </span>
        @elseif ($isFinished)
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700">
                {{ __('messages.results.status.finished') }}
            </span>
        @else
            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700">
                {{ $match->kickoff_at->locale('ar')->translatedFormat('j F H:i') }}
            </span>
        @endif
    </div>

    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3">
        <a href="{{ route('clubs.show', ['slug' => $match->homeClub->slug]) }}" class="min-w-0 flex items-center justify-end gap-2 text-end hover:text-red-700">
            <span class="truncate text-sm font-semibold text-slate-900">
                <span class="sm:hidden">{{ $match->homeClub->short_name }}</span>
                <span class="hidden sm:inline">{{ $match->homeClub->translate('name') }}</span>
            </span>
            <x-club-badge :club="$match->homeClub" size="sm" />
        </a>

        <a href="{{ route('matches.show', $match) }}" class="min-w-[4.5rem] rounded-lg bg-slate-900 px-3 py-1.5 text-center font-mono text-sm font-bold text-white hover:bg-red-700 transition">
            @if ($isFinished || $isLive)
                <span class="inline-flex items-center gap-1.5"><span>{{ $match->home_score }}</span><span>-</span><span>{{ $match->away_score }}</span></span>
            @else
                vs
            @endif
        </a>

        <a href="{{ route('clubs.show', ['slug' => $match->awayClub->slug]) }}" class="min-w-0 flex items-center justify-start gap-2 text-start hover:text-red-700">
            <x-club-badge :club="$match->awayClub" size="sm" />
            <span class="truncate text-sm font-semibold text-slate-900">
                <span class="sm:hidden">{{ $match->awayClub->short_name }}</span>
                <span class="hidden sm:inline">{{ $match->awayClub->translate('name') }}</span>
            </span>
        </a>
    </div>

    @if (!empty($match->scorers))
        <div class="mt-3 border-t border-slate-100 pt-2 text-xs text-slate-500">
            <span class="font-semibold text-slate-600">{{ __('messages.results.scorers') }}:</span>
            @foreach ($match->scorers as $scorer)
                @php
                    $locale = app()->getLocale();
                    $playerName = is_array($scorer['player'])
                        ? ($scorer['player'][$locale] ?? $scorer['player']['en'] ?? '')
                        : $scorer['player'];
                @endphp
                <span class="inline-block me-2">{{ $playerName }}{{ ! empty($scorer['own_goal']) ? ' (عكسي)' : '' }} ({{ $scorer['minute'] }}')</span>
            @endforeach
        </div>
    @endif
    <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px]">
        <span class="truncate text-slate-400">
            @if ($match->man_of_the_match)
                ⭐ {{ $match->man_of_the_match }}
            @else
                {{ $match->translate('venue') }}
            @endif
        </span>
        <div class="flex items-center gap-2 shrink-0">
            <x-admin-edit-link :href="route('admin.matches.edit', $match)" />
            <a href="{{ route('matches.show', $match) }}" class="font-semibold text-red-700 hover:underline">
                {{ __('messages.results.match_details') }}
            </a>
        </div>
    </div>
</article>
