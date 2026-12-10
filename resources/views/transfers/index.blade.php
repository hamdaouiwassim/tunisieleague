@extends('layouts.app')

@section('title', __('messages.transfers.title') . ' — ' . __('messages.site_short'))
@section('meta_description', __('messages.transfers.subtitle'))
@section('og_type', 'website')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ __('messages.transfers.title') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('messages.transfers.subtitle') }}</p>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('transfers.index') }}" class="mb-6 flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach (['all', 'official', 'rumor'] as $st)
                @php
                    $activeStatus = $status ?: 'all';
                    $url = route('transfers.index', array_filter([
                        'status' => $st === 'all' ? null : $st,
                        'type' => $type && $type !== 'all' ? $type : null,
                        'club' => $clubSlug ?: null,
                    ]));
                @endphp
                <a
                    href="{{ $url }}"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $activeStatus === $st ? 'bg-red-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
                >
                    {{ $st === 'all' ? __('messages.transfers.all_statuses') : __('messages.transfers.status.' . $st) }}
                </a>
            @endforeach
        </div>

        <select
            name="type"
            onchange="this.form.submit()"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 focus:border-red-600 focus:outline-none"
        >
            <option value="all">{{ __('messages.transfers.all_types') }}</option>
            @foreach (['permanent', 'loan', 'free'] as $t)
                <option value="{{ $t }}" @selected($type === $t)>
                    {{ __('messages.transfers.types.' . $t) }}
                </option>
            @endforeach
        </select>

        <select
            name="club"
            onchange="this.form.submit()"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 focus:border-red-600 focus:outline-none"
        >
            <option value="">{{ __('messages.nav.clubs') }}</option>
            @foreach ($clubs as $c)
                <option value="{{ $c->slug }}" @selected($clubSlug === $c->slug)>
                    {{ $c->translate('name') }}
                </option>
            @endforeach
        </select>

        @if ($status && $status !== 'all')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
    </form>

    @if ($transfers->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
            {{ __('messages.transfers.empty') }}
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($transfers as $transfer)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="mb-3 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $transfer->status === 'official' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ __('messages.transfers.status.' . $transfer->status) }}
                            </span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700">
                                {{ __('messages.transfers.types.' . $transfer->transfer_type) }}
                            </span>
                        </div>
                        <span class="text-slate-400">{{ $transfer->announced_at->locale('ar')->translatedFormat('j F Y') }}</span>
                    </div>

                    <div class="mb-3 flex items-baseline justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">{{ $transfer->translate('player_name') }}</h2>
                            <span class="text-xs font-semibold text-red-700">{{ __('messages.transfers.positions.' . $transfer->position) }}</span>
                        </div>
                        <span class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white">
                            {{ $transfer->translate('fee_display') }}
                        </span>
                    </div>

                    <div class="my-3 grid grid-cols-[1fr_auto_1fr] items-center gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                        <div class="min-w-0 flex items-center gap-2">
                            <x-club-badge :club="$transfer->fromClub" :label="$transfer->fromClubName()" size="sm" />
                            <div class="truncate">
                                <span class="block text-[10px] text-slate-400">{{ __('messages.transfers.from') }}</span>
                                <span class="font-semibold text-slate-800">{{ $transfer->fromClubName() }}</span>
                            </div>
                        </div>

                        <span class="text-base font-bold text-red-600">
                            {{ app()->getLocale() === 'ar' ? '←' : '→' }}
                        </span>

                        <div class="min-w-0 flex items-center justify-end gap-2 text-end">
                            <div class="truncate">
                                <span class="block text-[10px] text-slate-400">{{ __('messages.transfers.to') }}</span>
                                <span class="font-semibold text-slate-900">{{ $transfer->toClubName() }}</span>
                            </div>
                            <x-club-badge :club="$transfer->toClub" :label="$transfer->toClubName()" size="sm" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs leading-relaxed text-slate-600">
                            {{ $transfer->translate('summary') }}
                        </p>
                        <x-admin-edit-link :href="route('admin.transfers.edit', $transfer)" />
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $transfers->links() }}
        </div>
    @endif
@endsection
