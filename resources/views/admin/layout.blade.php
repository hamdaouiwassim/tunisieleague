<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'لوحة الإدارة — TunisieLeague')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Cairo', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col md:flex-row">
        <!-- Sidebar -->
        <aside class="w-full bg-slate-950 text-slate-200 flex flex-col md:fixed md:inset-y-0 md:start-0 md:z-30 md:w-64 md:overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="TunisieLeague" class="h-9 w-9 rounded-lg object-cover">
                    <div>
                        <span class="block text-sm font-extrabold text-white">TunisieLeague</span>
                        <span class="block text-[10px] text-slate-400">لوحة الإدارة</span>
                    </div>
                </a>
                <a href="{{ route('home') }}" class="text-xs text-slate-400 hover:text-white md:hidden">عرض الموقع</a>
            </div>

            <nav class="flex flex-wrap gap-1 p-3 md:flex-col">
                @php
                    $links = [
                        ['route' => 'admin.dashboard', 'label' => 'لوحة التحكم', 'active' => request()->routeIs('admin.dashboard')],
                        ['route' => 'admin.news.index', 'label' => 'الأخبار', 'active' => request()->routeIs('admin.news.*')],
                        ['route' => 'admin.matches.index', 'label' => 'المباريات والنتائج', 'active' => request()->routeIs('admin.matches.*')],
                        ['route' => 'admin.standings.edit', 'label' => 'جدول الترتيب', 'active' => request()->routeIs('admin.standings.*')],
                        ['route' => 'admin.scorers.index', 'label' => 'هدافو البطولة', 'active' => request()->routeIs('admin.scorers.*')],
                        ['route' => 'admin.transfers.index', 'label' => 'الانتقالات', 'active' => request()->routeIs('admin.transfers.*')],
                        ['route' => 'admin.clubs.index', 'label' => 'الأندية', 'active' => request()->routeIs('admin.clubs.*')],
                        ['route' => 'admin.members.index', 'label' => 'الطاقم واللاعبون', 'active' => request()->routeIs('admin.members.*')],
                        ['route' => 'admin.settings.edit', 'label' => 'إعدادات الموسم', 'active' => request()->routeIs('admin.settings.*')],
                    ];
                @endphp
                @foreach ($links as $link)
                    <a
                        href="{{ route($link['route']) }}"
                        class="rounded-lg px-3.5 py-2.5 text-sm font-semibold transition {{ $link['active'] ? 'bg-red-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto hidden border-t border-slate-800 p-4 md:block">
                <a href="{{ route('home') }}" class="mb-3 block rounded-lg border border-slate-700 px-3 py-2 text-center text-xs font-semibold text-slate-200 hover:bg-slate-800">
                    فتح الموقع العام
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-700 hover:text-white">
                        تسجيل الخروج ({{ auth()->user()->name }})
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 min-w-0 flex flex-col md:ps-64">
            <header class="border-b border-slate-200 bg-white px-6 py-4 flex items-center justify-between">
                <h1 class="text-lg font-extrabold text-slate-900">@yield('heading', 'لوحة التحكم')</h1>
                <div class="flex items-center gap-3 md:hidden">
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">خروج</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-6">
                @if (session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p class="font-bold mb-1">يرجى تصحيح الأخطاء التالية:</p>
                        <ul class="list-disc list-inside space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
