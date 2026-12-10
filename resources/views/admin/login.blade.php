<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول للإدارة — TunisieLeague</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Cairo', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
        <div class="mb-6 flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="TunisieLeague" class="h-11 w-11 rounded-xl object-cover shadow-xs">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">TunisieLeague</h1>
                <p class="text-xs text-slate-500">بوابة الإدارة</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">البريد الإلكتروني</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    dir="ltr"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-start focus:border-red-600 focus:outline-none"
                    placeholder="admin@tunisieleague.tn"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">كلمة المرور</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    dir="ltr"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-start focus:border-red-600 focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-red-600">
                <span>تذكرني</span>
            </label>

            <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition">
                تسجيل الدخول
            </button>
        </form>

        <div class="mt-6 border-t border-slate-100 pt-4 text-center">
            <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                → العودة إلى TunisieLeague
            </a>
        </div>
    </div>
</body>
</html>
