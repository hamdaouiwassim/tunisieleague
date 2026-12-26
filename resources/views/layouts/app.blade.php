<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageTitle = trim($__env->yieldContent('title', __('messages.site_name')));
        $metaDescription = trim($__env->yieldContent('meta_description', __('messages.tagline')));
        $canonicalUrl = trim($__env->yieldContent('canonical', url()->current()));
        if (app()->environment('production')) {
            $appUrlParts = parse_url((string) config('app.url'));
            $canonicalParts = parse_url($canonicalUrl);
            if (! empty($appUrlParts['scheme']) && ! empty($appUrlParts['host']) && ! in_array($appUrlParts['host'], ['localhost', '127.0.0.1'], true)) {
                $canonicalUrl = $appUrlParts['scheme'] . '://' . $appUrlParts['host']
                    . ($canonicalParts['path'] ?? '')
                    . (isset($canonicalParts['query']) ? '?' . $canonicalParts['query'] : '');
            }
        }
        $robotsContent = trim($__env->yieldContent('robots', 'index, follow'));
        $ogType = trim($__env->yieldContent('og_type', 'website'));
        $ogTitle = trim($__env->yieldContent('og_title', $pageTitle));
        $defaultOgImage = asset('images/og-default.png');
        $ogImage = trim($__env->yieldContent('og_image', $defaultOgImage));
    @endphp
    <title>{{ $pageTitle }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robotsContent }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- Open Graph -->
    <meta property="og:site_name" content="{{ __('messages.site_short') }}">
    <meta property="og:locale" content="ar_TN">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    @if ($ogImage === $defaultOgImage)
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    @stack('meta')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-5KZ4Q3QZ"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
    </script>
    <style>
        body {
            font-family: 'Cairo', system-ui, sans-serif;
        }
    </style>
</head>

<body class="min-h-screen overflow-x-hidden bg-slate-50 text-slate-900 antialiased flex flex-col">
    <!-- Top League Banner -->
    <div class="bg-slate-950 text-slate-200 text-xs border-b border-slate-800">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-2 sm:px-6 lg:px-8">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2 w-2 rounded-full bg-red-600"></span>
                <span class="font-semibold text-white">{{ __('messages.league_name') }}</span>
                <span class="hidden text-slate-400 sm:inline">• موسم {{ \App\Models\SiteSetting::currentSeason() }}</span>
            </div>

            <div class="flex items-center gap-4">
                <span class="hidden text-slate-400 md:inline">{{ __('messages.tagline') }}</span>
                <a
                    href="https://www.facebook.com/tunisieleaguenews"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded bg-slate-800 px-2.5 py-1 font-semibold text-slate-200 transition hover:bg-blue-600 hover:text-white"
                    aria-label="صفحة TunisieLeague على فيسبوك"
                >
                    <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                    </svg>
                    <span>فيسبوك</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.png') }}" alt="{{ __('messages.site_short') }}" class="h-10 w-10 rounded-lg object-cover shadow-xs">
                <div>
                    <span class="block text-base font-extrabold tracking-tight text-slate-900">
                        {{ __('messages.site_short') }}
                    </span>
                    <span class="hidden text-[11px] text-slate-500 sm:block">
                        موسم {{ \App\Models\SiteSetting::currentSeason() }}
                    </span>
                </div>
            </a>

            <nav aria-label="Main" class="hidden items-center gap-1 md:flex">
                @php
                    $isIntlNews = request()->routeIs('news.index') && request('category') === 'international';
                    $navItems = [
                        ['url' => route('home'), 'label' => __('messages.nav.home'), 'active' => request()->routeIs('home')],
                        ['url' => route('news.index'), 'label' => __('messages.nav.news'), 'active' => request()->routeIs('news.*') && !$isIntlNews],
                        ['url' => route('news.index', ['category' => 'international']), 'label' => __('messages.nav.international'), 'active' => $isIntlNews],
                        ['url' => route('results.index'), 'label' => __('messages.nav.results'), 'active' => request()->routeIs('results.*') || request()->routeIs('rounds.*')],
                        ['url' => route('standings.index'), 'label' => __('messages.nav.standings'), 'active' => request()->routeIs('standings.*')],
                        ['url' => route('transfers.index'), 'label' => __('messages.nav.transfers'), 'active' => request()->routeIs('transfers.*')],
                        ['url' => route('scorers.index'), 'label' => __('messages.nav.scorers'), 'active' => request()->routeIs('scorers.*')],
                        ['url' => route('clubs.index'), 'label' => __('messages.nav.clubs'), 'active' => request()->routeIs('clubs.*')],
                    ];
                @endphp
                @foreach ($navItems as $item)
                    <a href="{{ $item['url'] }}"
                        class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $item['active'] ? 'bg-red-50 text-red-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <!-- Mobile menu button -->
            <button type="button" id="mobile-menu-toggle"
                class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 md:hidden"
                aria-expanded="false" aria-controls="mobile-nav">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <nav id="mobile-nav" class="hidden border-t border-slate-200 bg-white px-4 py-3 md:hidden">
            <div class="flex flex-col gap-1">
                @foreach ($navItems as $item)
                    <a href="{{ $item['url'] }}"
                        class="rounded-lg px-3 py-2 text-sm font-semibold {{ $item['active'] ? 'bg-red-50 text-red-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-slate-200 bg-white">
        <div
            class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8">
            <p>{{ __('messages.footer.rights', ['year' => date('Y')]) }}</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('pages.about') }}" class="font-medium text-slate-600 hover:text-red-700">من نحن</a>
                <a href="{{ route('pages.privacy') }}" class="font-medium text-slate-600 hover:text-red-700">سياسة الخصوصية</a>
                <a href="{{ route('pages.terms') }}" class="font-medium text-slate-600 hover:text-red-700">الشروط والأحكام</a>
                <a
                    href="https://www.facebook.com/tunisieleaguenews"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-semibold text-blue-700 hover:underline"
                >
                    <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                    </svg>
                    <span>فيسبوك</span>
                </a>
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('mobile-menu-toggle')?.addEventListener('click', function () {
            const nav = document.getElementById('mobile-nav');
            if (!nav) return;
            const isHidden = nav.classList.toggle('hidden');
            this.setAttribute('aria-expanded', String(!isHidden));
        });
    </script>
</body>

</html>