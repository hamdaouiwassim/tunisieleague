@extends('admin.layout')

@section('title', 'لوحة التحكم — إدارة TunisieLeague')
@section('heading', 'لوحة التحكم')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-semibold text-slate-600">مزامنة الترتيب وإحصائيات الهدافين وإعادة توليد الروابط الصديقة لمحركات البحث.</p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.regenerate-slugs') }}" onsubmit="return confirm('هل تريد إعادة توليد جميع الروابط والـ Slugs للمباريات واللاعبين والمقالات؟')">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50">
                    إعادة توليد جميع الروابط (Slugs)
                </button>
            </form>
            <form method="POST" action="{{ route('admin.matches.audit-constraints') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100">
                    فحص قيود الجولات والمباريات
                </button>
            </form>
            <form method="POST" action="{{ route('admin.recalculate') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                    إعادة احتساب الترتيب والهدافين
                </button>
            </form>
        </div>
    </div>

    <x-round-audit-results />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <span class="text-xs font-semibold text-slate-500">الأندية</span>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['clubs'] }}</p>
            <a href="{{ route('admin.clubs.create') }}" class="mt-3 inline-block text-xs font-semibold text-red-700 hover:underline">+ إضافة نادي</a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <span class="text-xs font-semibold text-slate-500">المقالات والأخبار</span>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['news'] }}</p>
            <a href="{{ route('admin.news.create') }}" class="mt-3 inline-block text-xs font-semibold text-red-700 hover:underline">+ نشر مقال</a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <span class="text-xs font-semibold text-slate-500">المباريات</span>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['matches_total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['matches_live'] }} مباشر • {{ $stats['matches_scheduled'] }} قادمة</p>
            <a href="{{ route('admin.matches.create') }}" class="mt-2 inline-block text-xs font-semibold text-red-700 hover:underline">+ إضافة مباراة</a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <span class="text-xs font-semibold text-slate-500">الانتقالات</span>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['transfers_total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['transfers_official'] }} رسمي</p>
            <a href="{{ route('admin.transfers.create') }}" class="mt-2 inline-block text-xs font-semibold text-red-700 hover:underline">+ إضافة انتقال</a>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">آخر الأخبار</h2>
                <a href="{{ route('admin.news.index') }}" class="text-xs font-semibold text-red-700 hover:underline">إدارة الكل</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($recentNews as $article)
                    <div class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div class="truncate">
                            <p class="font-semibold text-slate-900 truncate">{{ $article->translate('title', 'ar') }}</p>
                            <p class="text-xs text-slate-500">{{ __('messages.news.categories.' . $article->category) }} • {{ $article->published_at->format('d/m/Y') }}</p>
                        </div>
                        <a href="{{ route('admin.news.edit', $article) }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">تعديل</a>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">آخر المباريات</h2>
                <a href="{{ route('admin.matches.index') }}" class="text-xs font-semibold text-red-700 hover:underline">إدارة الكل</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($recentMatches as $match)
                    <div class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">
                                {{ $match->homeClub->translate('name', 'ar') }}
                                <span class="mx-1 font-mono">{{ $match->status === 'scheduled' ? 'vs' : $match->home_score . ' - ' . $match->away_score }}</span>
                                {{ $match->awayClub->translate('name', 'ar') }}
                            </p>
                            <p class="text-xs text-slate-500">الجولة {{ $match->round }} • {{ __('messages.results.status.' . $match->status) }}</p>
                        </div>
                        <a href="{{ route('admin.matches.edit', $match) }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">تعديل</a>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
