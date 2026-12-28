@extends('layouts.app')

@php
    $pageTitle = $selectedClub
        ? __('messages.scorers.title') . ' — ' . $selectedClub->translate('name')
        : __('messages.scorers.title');
    $canonicalUrl = $selectedClub
        ? route('scorers.index', ['club' => $selectedClub->slug])
        : route('scorers.index');
@endphp

@section('title', $pageTitle . ' — ' . __('messages.site_short'))
@section('meta_description', $selectedClub ? __('messages.scorers.title') . ' — ' . $selectedClub->translate('name') . ' • ' . __('messages.league_name') : __('messages.scorers.subtitle'))
@section('canonical', $canonicalUrl)
@section('og_type', 'website')

@section('content')
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.scorers.subtitle') }}</p>
        </div>

        <div>
            <select
                aria-label="{{ __('messages.scorers.club') }}"
                onchange="if (this.value) window.location = this.value"
                class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-red-600 focus:outline-none"
            >
                <option value="{{ route('scorers.index') }}" @selected(! $selectedClub)>{{ __('messages.scorers.all_clubs') }}</option>
                @foreach ($clubs as $c)
                    <option value="{{ route('scorers.index', ['club' => $c->slug]) }}" @selected($clubSlug === $c->slug)>
                        {{ $c->translate('name') }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
        @if ($scorers->isEmpty())
            <p class="py-8 text-center text-sm text-slate-500">{{ __('messages.scorers.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">{{ __('messages.scorers.title') }}</caption>
                    <thead>
                        <tr class="border-b border-slate-200 text-xs text-slate-500">
                            <th scope="col" class="py-3 px-2 text-start">{{ __('messages.scorers.rank') }}</th>
                            <th scope="col" class="py-3 px-2 text-start">{{ __('messages.scorers.player') }}</th>
                            <th scope="col" class="py-3 px-2 text-start">{{ __('messages.scorers.club') }}</th>
                            <th scope="col" class="py-3 px-2 text-center hidden sm:table-cell">{{ __('messages.scorers.matches') }}</th>
                            <th scope="col" class="py-3 px-2 text-center">{{ __('messages.scorers.goals') }}</th>
                            <th scope="col" class="py-3 px-2 text-center">{{ __('messages.scorers.assists') }}</th>
                            <th scope="col" class="py-3 px-2 text-center hidden md:table-cell">{{ __('messages.scorers.penalties') }}</th>
                            @if (auth()->check() && auth()->user()->is_admin)
                                <th scope="col" class="py-3 px-2 text-end"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($scorers as $index => $scorer)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-2 font-bold">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded text-xs {{ $index === 0 ? 'bg-amber-100 text-amber-800' : ($index <= 2 ? 'bg-slate-200 text-slate-800' : 'text-slate-600') }}">
                                        {{ $index + 1 }}
                                    </span>
                                </td>
                                <td class="py-3 px-2">
                                    @php
                                        $scorerPhoto = $scorer->photoUrl();
                                        $playerProfile = $scorer->playerProfile();
                                        $scorerDisplayName = $scorer->displayPlayerName();
                                    @endphp
                                    <div class="flex items-center gap-2.5">
                                        <x-player-avatar :photo-url="$scorerPhoto" :name="$scorerDisplayName" class="h-8 w-8 rounded-full" icon-class="h-4 w-4" />
                                        @if ($playerProfile)
                                            <a href="{{ route('players.show', $playerProfile) }}" class="font-bold text-slate-900 hover:text-red-700 hover:underline">
                                                {{ $scorerDisplayName }}
                                            </a>
                                        @else
                                            <span class="font-bold text-slate-900">{{ $scorerDisplayName }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-2">
                                    <a href="{{ route('clubs.show', ['slug' => $scorer->club->slug]) }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 hover:text-red-700">
                                        <x-club-badge :club="$scorer->club" size="sm" />
                                        <span>
                                            <span class="sm:hidden">{{ $scorer->club->short_name }}</span>
                                            <span class="hidden sm:inline">{{ $scorer->club->translate('name') }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="py-3 px-2 text-center text-slate-600 hidden sm:table-cell">{{ $scorer->matches_played }}</td>
                                <td class="py-3 px-2 text-center font-extrabold text-red-700">{{ $scorer->goals }}</td>
                                <td class="py-3 px-2 text-center font-semibold text-slate-700">{{ $scorer->assists }}</td>
                                <td class="py-3 px-2 text-center text-slate-500 hidden md:table-cell">{{ $scorer->penalties }}</td>
                                @if (auth()->check() && auth()->user()->is_admin)
                                    <td class="py-3 px-2 text-end">
                                        <x-admin-edit-link :href="route('admin.scorers.edit', $scorer)" />
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
