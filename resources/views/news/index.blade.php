@extends('layouts.app')

@php
    $categoryLabel = ($category && $category !== 'all') ? __('messages.news.categories.' . $category) : null;
    $newsTitle = $categoryLabel ? __('messages.news.title') . ' — ' . $categoryLabel : __('messages.news.title');
    $categoryCanonical = $categoryLabel
        ? route('news.category', ['categorySlug' => str_replace('_', '-', $category)])
        : route('news.index');
@endphp

@section('title', $newsTitle . ' — ' . __('messages.site_short'))
@section('meta_description', $categoryLabel ? $newsTitle . ' • ' . __('messages.league_name') : __('messages.news.subtitle'))
@section('og_type', 'website')
@if ($search)
    @section('robots', 'noindex, follow')
@endif
@if ($articles->currentPage() > 1)
    @section('canonical', $articles->url($articles->currentPage()))
@elseif (! $search)
    @section('canonical', $categoryCanonical)
@endif
@push('meta')
    @if ($articles->previousPageUrl())
        <link rel="prev" href="{{ $articles->previousPageUrl() }}">
    @endif
    @if ($articles->nextPageUrl())
        <link rel="next" href="{{ $articles->nextPageUrl() }}">
    @endif
@endpush

@section('content')
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ __('messages.news.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.news.subtitle') }}</p>
        </div>

        <form method="GET" action="{{ route('news.index') }}" class="flex w-full max-w-sm gap-2">
            @if ($category)
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="{{ __('messages.news.search_placeholder') }}"
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-red-600 focus:outline-none"
            >
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                {{ __('messages.news.filter_btn') }}
            </button>
        </form>
    </div>

    <!-- Category Tabs -->
    <div class="mb-6 flex flex-wrap gap-2">
        @php
            $categories = ['all', 'match_report', 'club_news', 'national_team', 'analysis', 'international'];
            $activeCategory = $category ?: 'all';
        @endphp
        @foreach ($categories as $cat)
            @php
                if ($search) {
                    $catHref = $cat === 'all'
                        ? route('news.index', ['q' => $search])
                        : route('news.category', ['categorySlug' => str_replace('_', '-', $cat), 'q' => $search]);
                } else {
                    $catHref = $cat === 'all'
                        ? route('news.index')
                        : route('news.category', ['categorySlug' => str_replace('_', '-', $cat)]);
                }
            @endphp
            <a
                href="{{ $catHref }}"
                class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $activeCategory === $cat ? 'bg-red-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}"
            >
                {{ $cat === 'all' ? __('messages.news.all_categories') : __('messages.news.categories.' . $cat) }}
            </a>
        @endforeach
    </div>

    @if ($articles->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
            {{ __('messages.news.empty') }}
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($articles as $article)
                <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition hover:border-slate-300">
                    <div>
                        @if ($article->thumbnailUrl())
                            <a href="{{ route('news.show', ['slug' => $article->slug]) }}" class="block">
                                <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->translate('title') }}" loading="lazy" decoding="async" class="h-44 w-full object-cover">
                            </a>
                        @endif
                        <div class="p-5 pb-0">
                        <div class="mb-3 flex items-center justify-between gap-2 text-xs">
                            <span class="rounded-md bg-red-50 px-2.5 py-1 font-semibold text-red-700">
                                {{ __('messages.news.categories.' . $article->category) }}
                            </span>
                            <span class="text-slate-400">{{ $article->published_at->locale('ar')->translatedFormat('j F Y') }}</span>
                        </div>

                        <h2 class="text-lg font-bold leading-snug text-slate-900">
                            <a href="{{ route('news.show', ['slug' => $article->slug]) }}" class="hover:text-red-700">
                                {{ $article->translate('title') }}
                            </a>
                        </h2>

                        <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                            {{ $article->translate('excerpt') }}
                        </p>
                        </div>
                    </div>

                    <div class="m-5 mt-5 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <div class="flex items-center gap-2">
                            @if ($article->club)
                                <x-club-badge :club="$article->club" size="sm" />
                                <span class="font-medium text-slate-700">{{ $article->club->translate('name') }}</span>
                            @else
                                <span>{{ $article->author_name }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span>{{ __('messages.news.min_read', ['min' => $article->reading_minutes]) }}</span>
                            <x-article-edit-link :article="$article" />
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $articles->links() }}
        </div>
    @endif
@endsection
