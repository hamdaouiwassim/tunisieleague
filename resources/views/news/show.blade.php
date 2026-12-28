@extends('layouts.app')

@section('title', $article->translate('title') . ' — ' . __('messages.site_short'))
@section('meta_description', $article->translate('excerpt'))
@section('canonical', route('news.show', ['slug' => $article->slug]))
@section('robots', $article->isPublished() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow')
@section('og_type', 'article')
@section('og_title', $article->translate('title'))
@if ($article->thumbnailUrl())
@section('og_image', $article->thumbnailUrl())
@endif

@push('meta')
    <meta property="article:published_time" content="{{ $article->published_at->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ ($article->updated_at ?? $article->published_at)->toIso8601String() }}">
    <meta property="article:author" content="{{ $article->author_name }}">
    <meta property="article:section" content="{{ __('messages.news.categories.' . $article->category) }}">
    @php
        $articleUrl = route('news.show', ['slug' => $article->slug]);
        $articleJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $articleUrl,
            ],
            'headline' => $article->translate('title'),
            'description' => $article->translate('excerpt'),
            'image' => [$article->thumbnailUrl() ?: asset('images/og-default.png')],
            'datePublished' => $article->published_at->toIso8601String(),
            'dateModified' => ($article->updated_at ?? $article->published_at)->toIso8601String(),
            'inLanguage' => 'ar',
            'articleSection' => __('messages.news.categories.' . $article->category),
            'wordCount' => \App\Models\NewsArticle::countWords((string) $article->translate('body')),
            'author' => [
                '@type' => 'Person',
                'name' => $article->author_name,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => __('messages.site_short'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/logo.png'),
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($articleJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('news.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
            <span>{{ app()->getLocale() === 'ar' ? '→' : '←' }}</span>
            <span>{{ __('messages.news.back_to_news') }}</span>
        </a>
    </div>

    @if (! $article->isPublished())
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <div class="flex items-center gap-2 font-bold">
                <span class="rounded-full bg-amber-200 px-2.5 py-0.5 text-xs font-extrabold text-amber-900">معاينة مسودة</span>
                <span>هذا المقال غير منشور بعد ولا يظهر للزوار — مرئي للإدارة فقط.</span>
            </div>
            <a href="{{ route('admin.news.edit', $article) }}" class="rounded-lg bg-amber-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-800 transition">
                تعديل المقال
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-red-50 px-3 py-1 font-semibold text-red-700">
                        {{ __('messages.news.categories.' . $article->category) }}
                    </span>
                    @if ($article->leagueMatch)
                        <a href="{{ route('matches.show', $article->leagueMatch) }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-700 hover:bg-slate-200">
                            <x-club-badge :club="$article->leagueMatch->homeClub" size="sm" />
                            <span>{{ $article->leagueMatch->homeClub->translate('name') }}</span>
                            @if ($article->leagueMatch->status !== 'scheduled')
                                <span class="font-mono font-bold text-slate-900">{{ $article->leagueMatch->home_score }} - {{ $article->leagueMatch->away_score }}</span>
                            @else
                                <span class="text-slate-400">vs</span>
                            @endif
                            <span>{{ $article->leagueMatch->awayClub->translate('name') }}</span>
                            <x-club-badge :club="$article->leagueMatch->awayClub" size="sm" />
                        </a>
                    @elseif ($article->club)
                        <a href="{{ route('clubs.show', ['slug' => $article->club->slug]) }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-700 hover:bg-slate-200">
                            <x-club-badge :club="$article->club" size="sm" />
                            <span>{{ $article->club->translate('name') }}</span>
                        </a>
                    @endif
                    @if ($article->player)
                        <a href="{{ route('players.show', $article->player) }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 font-semibold text-red-700 hover:bg-red-100">
                            <x-player-avatar :photo-url="$article->player->photoUrl()" :name="$article->player->displayName()" class="h-5 w-5 rounded-full" icon-class="h-3 w-3" />
                            <span>{{ $article->player->displayName() }}</span>
                        </a>
                    @endif
                    @if ($article->competitionLabel() && $article->competitionSlug())
                        <a href="{{ route('competitions.show', ['competitionSlug' => $article->competitionSlug()]) }}"
                            class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 font-bold text-amber-900 hover:bg-amber-200">
                            <span>🏆 {{ $article->competitionLabel() }}</span>
                        </a>
                    @endif
                </div>
                <x-article-edit-link :article="$article" />
            </div>

            <h1 class="text-2xl font-extrabold leading-tight text-slate-900 sm:text-3xl">
                {{ $article->translate('title') }}
            </h1>

            <div class="mt-4 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-5 text-xs text-slate-500">
                <span
                    class="font-semibold text-slate-700">{{ __('messages.news.by_author', ['author' => $article->author_name]) }}</span>
                <span>•</span>
                <span>{{ $article->published_at->locale('ar')->translatedFormat('j F Y، H:i') }}</span>
                <span>•</span>
                <span>{{ __('messages.news.min_read', ['min' => $article->reading_minutes]) }}</span>
            </div>

            @if ($article->thumbnailUrl())
                <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                    <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->translate('title') }}"
                        class="max-h-96 w-full object-cover">
                </div>
            @endif

            <p class="mt-5 text-base font-medium leading-relaxed text-slate-700">
                {{ $article->translate('excerpt') }}
            </p>

            @php
                $rawBody = str_replace(['&nbsp;', "\xC2\xA0"], ' ', $article->translate('body'));
                $isHtml = $rawBody !== strip_tags($rawBody);
                $safeBody = $isHtml
                    ? strip_tags($rawBody, '<p><br><strong><b><em><i><u><s><h2><h3><h4><ul><ol><li><blockquote><a><span><table><thead><tbody><tfoot><tr><th><td>')
                    : nl2br(e($rawBody));
            @endphp
            <div class="article-rich-content mt-5 text-base leading-relaxed text-slate-800 break-words">
                {!! $safeBody !!}
            </div>

            @php
                $shareUrl = route('news.show', ['slug' => $article->slug]);
                $shareTitle = $article->translate('title');
                $encodedUrl = urlencode($shareUrl);
                $encodedTitle = urlencode($shareTitle);
                $encodedWhatsapp = urlencode($shareTitle . ' ' . $shareUrl);
            @endphp
            <div class="mt-8 border-t border-slate-100 pt-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="text-sm font-extrabold text-slate-900">{{ __('messages.news.share_article') }}</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#1877F2] px-3 py-1.5 text-xs font-bold text-white transition hover:opacity-90"
                        >
                            <span>فيسبوك</span>
                        </a>
                        <a
                            href="https://twitter.com/intent/tweet?url={{ $encodedUrl }}&text={{ $encodedTitle }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-slate-800"
                        >
                            <span>إكس (X)</span>
                        </a>
                        <a
                            href="https://wa.me/?text={{ $encodedWhatsapp }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#25D366] px-3 py-1.5 text-xs font-bold text-white transition hover:opacity-90"
                        >
                            <span>واتساب</span>
                        </a>
                        <a
                            href="https://t.me/share/url?url={{ $encodedUrl }}&text={{ $encodedTitle }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#0088CC] px-3 py-1.5 text-xs font-bold text-white transition hover:opacity-90"
                        >
                            <span>تيليغرام</span>
                        </a>
                        <a
                            href="https://www.linkedin.com/sharing/share-offsite/?url={{ $encodedUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#0A66C2] px-3 py-1.5 text-xs font-bold text-white transition hover:opacity-90"
                        >
                            <span>لينكدإن</span>
                        </a>
                        <button
                            type="button"
                            data-copy-link="{{ $shareUrl }}"
                            data-copy-label="{{ __('messages.news.copy_link') }}"
                            data-copied-label="{{ __('messages.news.link_copied') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            <span>{{ __('messages.news.copy_link') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </article>

        <aside class="min-w-0 lg:col-span-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-4 text-lg font-extrabold text-slate-900">{{ __('messages.news.related_news') }}</h2>
                <div class="space-y-4">
                    @forelse ($related as $item)
                        <article class="border-b border-slate-100 pb-4 last:border-b-0 last:pb-0">
                            <a href="{{ route('news.show', ['slug' => $item->slug]) }}" class="group flex items-start gap-3">
                                @if ($item->thumbnailUrl())
                                    <img
                                        src="{{ $item->thumbnailUrl() }}"
                                        alt="{{ $item->translate('title') }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-16 w-20 shrink-0 rounded-lg border border-slate-200 object-cover"
                                    >
                                @endif
                                <div class="min-w-0 flex-1">
                                    <span class="text-[11px] font-semibold text-red-700">
                                        {{ __('messages.news.categories.' . $item->category) }}
                                    </span>
                                    <h3 class="mt-0.5 line-clamp-2 text-sm font-bold leading-snug text-slate-900 group-hover:text-red-700">
                                        {{ $item->translate('title') }}
                                    </h3>
                                    <span class="mt-1 block text-xs text-slate-400">{{ $item->published_at->diffForHumans() }}</span>
                                </div>
                            </a>
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">{{ __('messages.news.empty') }}</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection