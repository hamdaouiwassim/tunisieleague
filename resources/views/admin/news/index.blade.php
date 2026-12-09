@extends('admin.layout')

@section('title', 'الأخبار — إدارة TunisieLeague')
@section('heading', 'إدارة الأخبار والمقالات')

@section('content')
    <div class="mb-5 flex items-center justify-between">
        <p class="text-sm text-slate-600">نشر وإدارة المقالات والأخبار الرياضية.</p>
        <a href="{{ route('admin.news.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
            + نشر مقال
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">العنوان</th>
                        <th class="px-4 py-3 text-start">التصنيف</th>
                        <th class="px-4 py-3 text-start">النادي</th>
                        <th class="px-4 py-3 text-start">تاريخ النشر</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($articles as $article)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($article->thumbnailUrl())
                                        <img src="{{ $article->thumbnailUrl() }}" alt="" class="h-10 w-14 shrink-0 rounded-md object-cover border border-slate-200">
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
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $article->club?->translate('name', 'ar') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $article->published_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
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
@endsection
