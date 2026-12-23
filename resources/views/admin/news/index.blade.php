@extends('admin.layout')

@section('title', 'الأخبار — إدارة TunisieLeague')
@section('heading', 'إدارة الأخبار والمقالات')

@section('content')
    <div data-bulk-container>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">نشر وإدارة المقالات والأخبار الرياضية.</p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.news.compress-thumbnails') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                    ضغط الصور المصغرة
                </button>
            </form>
            <form method="POST" action="{{ route('admin.news.destroy-selected') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-bulk-delete-btn disabled class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                    حذف المحدد
                </button>
            </form>
            <a href="{{ route('admin.news.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                + نشر مقال
            </a>
        </div>
    </div>

    <x-admin-search-bar
        :action="route('admin.news.index')"
        :value="$q ?? ''"
        placeholder="ابحث في الأخبار (العنوان، الكاتب، النادي)..."
    />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-10">
                            <input type="checkbox" data-select-all aria-label="تحديد الكل" class="rounded border-slate-300 text-red-600">
                        </th>
                        <th class="px-4 py-3 text-start">العنوان</th>
                        <th class="px-4 py-3 text-start">التصنيف</th>
                        <th class="px-4 py-3 text-start">الحالة</th>
                        <th class="px-4 py-3 text-start">النادي</th>
                        <th class="px-4 py-3 text-start">تاريخ النشر</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($articles as $article)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $article->id }}" data-row-checkbox aria-label="تحديد المقال" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($article->thumbnailUrl())
                                        <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->translate('title', 'ar') }}" class="h-10 w-14 shrink-0 rounded-md object-cover border border-slate-200">
                                    @endif
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            {{ $article->translate('title', 'ar') }}
                                            @if ($article->is_featured)
                                                <span class="ms-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">مميز</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ __('messages.news.categories.' . $article->category) }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($article->isPublished())
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700">منشور</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-700">مسودة</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($article->leagueMatch)
                                    {{ $article->leagueMatch->homeClub?->translate('name', 'ar') }} ضد {{ $article->leagueMatch->awayClub?->translate('name', 'ar') }}
                                @else
                                    {{ $article->club?->translate('name', 'ar') ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $article->published_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('news.show', ['slug' => $article->slug]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100">معاينة</a>
                                    <a href="{{ route('admin.news.edit', $article) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.news.destroy', $article) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا المقال؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $articles->links() }}</div>
    </div>
@endsection
