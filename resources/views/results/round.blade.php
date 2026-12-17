@extends('layouts.app')

@section('title', __('messages.results.round_title', ['round' => $round]) . ' — ' . __('messages.site_short'))
@section('meta_description', __('messages.results.round_subtitle', ['round' => $round]))
@section('canonical', route('rounds.show', ['round' => $round, 'season' => $season]))
@section('og_type', 'website')

@php
    $roundIndex = $rounds->search($round);
    $prevRound = ($roundIndex !== false && $roundIndex > 0) ? $rounds->get($roundIndex - 1) : null;
    $nextRound = ($roundIndex !== false && $roundIndex < $rounds->count() - 1) ? $rounds->get($roundIndex + 1) : null;
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('results.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
                <span>→</span>
                <span>{{ __('messages.results.back_to_results') }}</span>
            </a>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">
                {{ __('messages.results.round_title', ['round' => $round]) }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.results.round_subtitle', ['round' => $round]) }}</p>
        </div>

        <a href="{{ route('standings.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-800 shadow-xs transition hover:border-red-600 hover:text-red-700">
            {{ __('messages.home.standings_title') }}
        </a>
    </div>

    <!-- Round Switcher -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div class="flex items-center gap-2">
            @if ($prevRound !== null)
                <a href="{{ route('rounds.show', ['round' => $prevRound, 'season' => $season]) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-red-600 hover:text-red-700">
                    → {{ __('messages.results.prev_round') }} ({{ $prevRound }})
                </a>
            @endif
            @if ($nextRound !== null)
                <a href="{{ route('rounds.show', ['round' => $nextRound, 'season' => $season]) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-red-600 hover:text-red-700">
                    {{ __('messages.results.next_round') }} ({{ $nextRound }}) ←
                </a>
            @endif
        </div>

        @if ($rounds->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($rounds as $r)
                    <a
                        href="{{ route('rounds.show', ['round' => $r, 'season' => $season]) }}"
                        class="rounded-lg px-2.5 py-1 text-xs font-bold transition {{ $r === $round ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                    >
                        {{ $r }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Round Matches -->
    @if ($matches->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            {{ __('messages.results.empty') }}
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($matches as $match)
                <x-match-card :match="$match" />
            @endforeach
        </div>
    @endif
@endsection
