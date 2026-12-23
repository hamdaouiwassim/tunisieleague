@extends('admin.layout')

@section('title', 'الأندية — إدارة TunisieLeague')
@section('heading', 'إدارة الأندية')

@section('content')
    <div data-bulk-container>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">جميع أندية الرابطة المحترفة الأولى التونسية.</p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.clubs.compress-logos') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                    ضغط الشعارات
                </button>
            </form>
            <form method="POST" action="{{ route('admin.clubs.destroy-selected') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-bulk-delete-btn disabled class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                    حذف المحدد
                </button>
            </form>
            <a href="{{ route('admin.clubs.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                + إضافة نادي
            </a>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.clubs.index') }}" class="rounded-full px-4 py-1.5 text-xs font-bold {{ ($type ?? '') === '' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}">الكل</a>
        <a href="{{ route('admin.clubs.index', ['type' => 'domestic']) }}" class="rounded-full px-4 py-1.5 text-xs font-bold {{ ($type ?? '') === 'domestic' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}">أندية تونسية</a>
        <a href="{{ route('admin.clubs.index', ['type' => 'foreign']) }}" class="rounded-full px-4 py-1.5 text-xs font-bold {{ ($type ?? '') === 'foreign' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}">أندية أجنبية (للمسابقات)</a>
    </div>

    <x-admin-search-bar
        :action="route('admin.clubs.index')"
        :value="$q ?? ''"
        :clear-url="route('admin.clubs.index', array_filter(['type' => ($type ?? '') !== '' ? $type : null]))"
        placeholder="ابحث باسم النادي، الرمز، المدينة، أو الملعب..."
    >
        @if (($type ?? '') !== '')
            <input type="hidden" name="type" value="{{ $type }}">
        @endif
    </x-admin-search-bar>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-10">
                            <input type="checkbox" data-select-all aria-label="تحديد الكل" class="rounded border-slate-300 text-red-600">
                        </th>
                        <th class="px-4 py-3 text-start">النادي</th>
                        <th class="px-4 py-3 text-start">المدينة</th>
                        <th class="px-4 py-3 text-start">الملعب</th>
                        <th class="px-4 py-3 text-center">الألقاب</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($clubs as $club)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $club->id }}" data-row-checkbox aria-label="تحديد النادي" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                <div class="flex items-center gap-2.5">
                                    <x-club-badge :club="$club" size="sm" />
                                    <div>
                                        <span class="flex items-center gap-1.5">
                                            <span>{{ $club->translate('name', 'ar') }}</span>
                                            @if ($club->is_foreign)
                                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">أجنبي</span>
                                            @endif
                                        </span>
                                        <span class="text-xs text-slate-400">{{ $club->short_name }} • {{ $club->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $club->translate('city', 'ar') }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $club->translate('stadium', 'ar') }}</td>
                            <td class="px-4 py-3 text-center font-bold text-slate-800">{{ $club->titles_count }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.members.index', ['club_id' => $club->id]) }}" class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700 hover:bg-sky-100">الطاقم واللاعبون</a>
                                    <a href="{{ route('admin.clubs.edit', $club) }}#coach-changes" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100">تغيير المدرب</a>
                                    <a href="{{ route('admin.clubs.edit', $club) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.clubs.destroy', $club) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا النادي؟')">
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

    <div class="mt-4">{{ $clubs->links() }}</div>
    </div>
@endsection
