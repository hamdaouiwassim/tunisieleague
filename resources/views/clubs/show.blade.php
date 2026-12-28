@extends('layouts.app')

@section('title', $club->translate('name') . ' — ' . __('messages.site_short'))
@section('meta_description', $club->translate('name') . ' — ' . $club->translate('city') . ' • ' . $club->translate('stadium'))
@section('canonical', route('clubs.show', ['slug' => $club->slug]))
@section('og_type', 'profile')
@section('og_title', $club->translate('name') . ' — ' . __('messages.site_short'))
@if ($club->logoUrl())
@section('og_image', $club->logoUrl())
@endif

@push('meta')
    @php
        $clubJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'SportsTeam',
                    'name' => $club->translate('name'),
                    'alternateName' => $club->short_name,
                    'url' => route('clubs.show', ['slug' => $club->slug]),
                    'logo' => $club->logoUrl(),
                    'sport' => 'Football',
                    'foundingDate' => $club->founded_year ? (string) $club->founded_year : null,
                    'location' => [
                        '@type' => 'Place',
                        'name' => $club->translate('stadium') ?: $club->translate('city'),
                    ],
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => __('messages.nav.home'), 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => __('messages.nav.clubs'), 'item' => route('clubs.index')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $club->translate('name'), 'item' => route('clubs.show', ['slug' => $club->slug])],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($clubJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <!-- Club Header -->
    <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <x-club-badge :club="$club" size="xl" />
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $club->translate('name') }}</h1>
                        <x-admin-edit-link :href="route('admin.clubs.edit', $club)" />
                    </div>
                    <p class="mt-1 text-sm text-slate-600">{{ $club->translate('city') }} • {{ $club->translate('stadium') }}</p>
                </div>
            </div>

            <div class="flex gap-6 text-center">
                <div class="rounded-xl bg-slate-50 px-4 py-2.5">
                    <span class="block text-[11px] text-slate-500">{{ __('messages.clubs.founded') }}</span>
                    <span class="text-lg font-extrabold text-slate-900">{{ $club->founded_year }}</span>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-2.5">
                    <span class="block text-[11px] text-slate-500">{{ __('messages.clubs.titles') }}</span>
                    <span class="text-lg font-extrabold text-red-700">{{ $club->titles_count }}</span>
                </div>
            </div>
        </div>
    </section>

    @if ($clubSummary || $topScorers->isNotEmpty())
        <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
            @if ($clubSummary)
                <!-- Current Position & Last 5 Results -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $topScorers->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">المركز الحالي وآخر 5 مباريات</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('messages.league_name') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-xl bg-red-50 px-3 py-1.5 text-xs font-extrabold text-red-700 border border-red-200">
                                المركز: {{ $clubSummary['position'] ? '#' . $clubSummary['position'] : '—' }}
                            </span>
                            <span class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-extrabold text-slate-800">
                                {{ $clubSummary['points'] }} نقطة
                            </span>
                            <span class="rounded-xl bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 border border-slate-200">
                                {{ $clubSummary['played'] }} مباراة
                            </span>
                        </div>
                    </div>

                    @if (! empty($clubSummary['last_five']))
                        <div class="mb-3 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-slate-600">سلسلة النتائج:</span>
                            <div class="flex items-center gap-1.5">
                                @foreach ($clubSummary['last_five'] as $item)
                                    @php
                                        $badgeClass = match ($item['result']) {
                                            'W' => 'bg-emerald-600 text-white',
                                            'L' => 'bg-rose-600 text-white',
                                            default => 'bg-amber-500 text-white',
                                        };
                                    @endphp
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-black {{ $badgeClass }}">
                                        {{ $item['result'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($clubSummary['last_five'] as $item)
                                @php
                                    $badgeClass = match ($item['result']) {
                                        'W' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'L' => 'bg-rose-100 text-rose-800 border-rose-200',
                                        default => 'bg-amber-100 text-amber-800 border-amber-200',
                                    };
                                @endphp
                                <a href="{{ route('matches.show', $item['slug']) }}" class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-xs transition hover:border-slate-300 hover:bg-white">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md border text-[11px] font-black {{ $badgeClass }}">
                                            {{ $item['result'] }}
                                        </span>
                                        <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">
                                            {{ $item['is_home'] ? 'Home' : 'Away' }}
                                        </span>
                                        @if (! empty($item['opponent_logo_url']))
                                            <img src="{{ $item['opponent_logo_url'] }}" alt="{{ $item['opponent_name'] }}" class="h-5 w-5 shrink-0 object-contain" loading="lazy">
                                        @endif
                                        <span class="truncate font-bold text-slate-800">{{ $item['opponent_short'] ?: $item['opponent_name'] }}</span>
                                    </div>
                                    <span class="shrink-0 font-extrabold text-slate-900" dir="ltr">{{ $item['score'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">لا توجد مباريات منتهية مسجلة بعد.</p>
                    @endif
                </section>
            @endif

            <!-- Best Goalers in the Team -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs {{ $clubSummary ? 'lg:col-span-5' : 'lg:col-span-12' }}">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold text-slate-900">أفضل هدافي الفريق</h2>
                    <a href="{{ route('scorers.index', ['club' => $club->slug]) }}" class="text-xs font-bold text-red-700 hover:underline">
                        جدول الهدافين
                    </a>
                </div>

                @if ($topScorers->isEmpty())
                    <p class="text-xs text-slate-500">لا يوجد هدافون مسجلون لهذا الفريق بعد.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($topScorers as $index => $scorer)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2.5">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[11px] font-black text-slate-700">
                                        {{ $index + 1 }}
                                    </span>
                                    <x-player-avatar :photo-url="$scorer->photoUrl()" :name="$scorer->displayPlayerName()" class="h-9 w-9 rounded-full" icon-class="h-4 w-4" />
                                    <div class="min-w-0">
                                        @if ($scorer->player_slug)
                                            <a href="{{ route('players.show', $scorer->player_slug) }}" class="block truncate text-xs font-extrabold text-slate-900 hover:text-red-700">
                                                {{ $scorer->displayPlayerName() }}
                                            </a>
                                        @else
                                            <p class="truncate text-xs font-extrabold text-slate-900">{{ $scorer->displayPlayerName() }}</p>
                                        @endif
                                        <p class="text-[11px] text-slate-500">
                                            {{ $scorer->matches_played }} مباراة
                                            @if ($scorer->assists > 0)
                                                • {{ $scorer->assists }} تمريرة حاسمة
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-lg bg-red-600 px-2.5 py-1 text-xs font-black text-white">
                                    {{ $scorer->goals }} هدف
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    @endif

    <!-- Club Staff & Squad Members -->
    <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Club Staff -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5">
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">{{ __('messages.clubs.staff') }}</h2>
            <div class="space-y-3">
                @forelse ($club->staff as $member)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3">
                        <div class="flex items-center gap-3">
                            <x-player-avatar :photo-url="$member->photoUrl()" :name="$member->name" class="h-11 w-11 rounded-full" icon-class="h-6 w-6" />
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs font-medium text-red-700">{{ $member->role }}</p>
                            </div>
                        </div>
                        @if ($member->nationality)
                            <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-600 border border-slate-200">{{ $member->nationality }}</span>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ __('messages.clubs.no_staff') }}</p>
                @endforelse
            </div>

            @if ($club->coachChanges->isNotEmpty())
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h3 class="mb-3 text-sm font-extrabold text-slate-900">تغييرات المدربين في الموسم</h3>
                    <div class="space-y-2.5">
                        @foreach ($club->coachChanges as $change)
                            <div class="rounded-xl border border-amber-200/80 bg-amber-50/40 p-3 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                    <span class="rounded bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-900" dir="ltr">{{ $change->season }}</span>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $change->changed_at->locale('ar')->translatedFormat('j F Y') }}</span>
                                </div>
                                <p class="font-bold text-slate-900">
                                    @if ($change->outgoing_coach_name)
                                        <span class="text-slate-500 line-through">{{ $change->outgoing_coach_name }}</span>
                                        <span class="mx-1 text-red-700">←</span>
                                    @endif
                                    <span>{{ $change->incoming_coach_name }}</span>
                                </p>
                                @if ($change->reason)
                                    <p class="mt-1 text-[11px] text-slate-600">{{ $change->reason }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <!-- Squad Members -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7">
            <h2 class="mb-4 text-lg font-extrabold text-slate-900">{{ __('messages.clubs.squad') }}</h2>
            @php
                $playersByGroup = $club->players->groupBy(fn ($p) => $p->positionGroup());
                $groupLabels = \App\Models\ClubMember::positionGroupLabels();
            @endphp
            @if ($club->players->isEmpty())
                <p class="text-xs text-slate-500">{{ __('messages.clubs.no_squad') }}</p>
            @else
                <div class="space-y-5">
                    @foreach ($groupLabels as $groupKey => $groupLabel)
                        @if ($playersByGroup->has($groupKey))
                            <div>
                                <h3 class="mb-2.5 text-xs font-extrabold text-red-700">{{ $groupLabel }}</h3>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach ($playersByGroup->get($groupKey) as $player)
                                        <a href="{{ route('players.show', $player) }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 transition hover:border-red-200 hover:bg-red-50/30">
                                            <div class="flex items-center gap-3">
                                                <x-player-avatar :photo-url="$player->photoUrl()" :name="$player->name" class="h-11 w-11 rounded-full" icon-class="h-6 w-6" />
                                                <div>
                                                    <p class="text-sm font-bold text-slate-900 hover:text-red-700">
                                                        @if ($player->squad_number)
                                                            <span class="text-xs font-extrabold text-red-700">#{{ $player->squad_number }}</span>
                                                        @endif
                                                        {{ $player->displayName() }}
                                                    </p>
                                                    <p class="text-xs text-slate-500">
                                                        {{ $player->role }}@if ($player->displayRoleCode()) <span dir="ltr" class="ms-1 inline-block rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-extrabold text-slate-700">{{ $player->displayRoleCode() }}</span>@endif
                                                    </p>
                                                </div>
                                            </div>
                                            @if ($player->nationality)
                                                <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-600 border border-slate-200">{{ $player->nationality }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <!-- Club Matches -->
        <section class="lg:col-span-7">
            <h2 class="mb-4 text-xl font-extrabold text-slate-900">{{ __('messages.clubs.recent_matches') }}</h2>
            <div id="club-matches-list" class="space-y-4">
                @if ($matches->isNotEmpty())
                    @include('clubs.partials.match-cards', ['matches' => $matches])
                @else
                    <p class="text-sm text-slate-500">{{ __('messages.results.empty') }}</p>
                @endif
            </div>
            @if ($matches->hasMorePages())
                <div id="club-matches-load-more-wrap" class="mt-6 flex justify-center">
                    <button
                        type="button"
                        id="club-matches-load-more"
                        data-next-url="{{ $matches->nextPageUrl() }}"
                        data-label-default="{{ __('messages.clubs.load_more_matches') }}"
                        data-label-loading="{{ __('messages.clubs.loading_matches') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-800 shadow-xs transition hover:border-red-600 hover:bg-red-50 hover:text-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ __('messages.clubs.load_more_matches') }}
                    </button>
                </div>
            @endif
        </section>

        <!-- Club News & Transfers -->
        <aside class="space-y-8 lg:col-span-5">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">{{ __('messages.clubs.club_news') }}</h2>
                <div class="space-y-4">
                    @forelse ($news as $article)
                        <article class="border-b border-slate-100 pb-3 last:border-b-0 last:pb-0">
                            <div class="flex items-start gap-3">
                                @if ($article->thumbnailUrl())
                                    <a href="{{ route('news.show', ['slug' => $article->slug]) }}" class="shrink-0">
                                        <img
                                            src="{{ $article->thumbnailUrl() }}"
                                            alt="{{ $article->translate('title') }}"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-16 w-20 rounded-lg border border-slate-200 object-cover"
                                        >
                                    </a>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold leading-snug text-slate-900">
                                        <a href="{{ route('news.show', ['slug' => $article->slug]) }}" class="hover:text-red-700">
                                            {{ $article->translate('title') }}
                                        </a>
                                    </h3>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <p class="text-xs text-slate-500">{{ $article->published_at->diffForHumans() }}</p>
                                        <x-article-edit-link :article="$article" />
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">{{ __('messages.news.empty') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">{{ __('messages.clubs.club_transfers') }}</h2>
                <div class="space-y-3">
                    @forelse ($transfers as $transfer)
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3 text-xs last:border-b-0 last:pb-0">
                            <div>
                                <span class="block font-bold text-slate-900">{{ $transfer->translate('player_name') }}</span>
                                <span class="text-slate-500">{{ $transfer->fromClubName() }} {{ app()->getLocale() === 'ar' ? '←' : '→' }} {{ $transfer->toClubName() }}</span>
                            </div>
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $transfer->status === 'official' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ __('messages.transfers.status.' . $transfer->status) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">{{ __('messages.transfers.empty') }}</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>

    @if ($matches->hasMorePages())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const button = document.getElementById('club-matches-load-more');
                const wrap = document.getElementById('club-matches-load-more-wrap');
                const list = document.getElementById('club-matches-list');
                if (!button || !wrap || !list) return;

                button.addEventListener('click', async () => {
                    const nextUrl = button.dataset.nextUrl;
                    if (!nextUrl || button.disabled) return;

                    button.disabled = true;
                    button.textContent = button.dataset.labelLoading || '...';

                    try {
                        const res = await fetch(nextUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (!res.ok) throw new Error('Failed to load');
                        const data = await res.json();

                        if (data.html) {
                            list.insertAdjacentHTML('beforeend', data.html);
                        }

                        if (data.has_more && data.next_page_url) {
                            button.dataset.nextUrl = data.next_page_url;
                            button.disabled = false;
                            button.textContent = button.dataset.labelDefault || '';
                        } else {
                            wrap.remove();
                        }
                    } catch (e) {
                        button.disabled = false;
                        button.textContent = button.dataset.labelDefault || '';
                    }
                });
            });
        </script>
    @endif
@endsection
