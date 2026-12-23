@extends('admin.layout')

@section('title', 'هدافو البطولة — إدارة TunisieLeague')
@section('heading', 'إدارة هدافي البطولة')

@section('content')
    <div data-bulk-container>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">إدارة ترتيب الهدافين والتمريرات الحاسمة وضربات الجزاء.</p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.recalculate') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                    إعادة احتساب الترتيب والهدافين
                </button>
            </form>
            <form method="POST" action="{{ route('admin.scorers.compress-photos') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                    ضغط الصور
                </button>
            </form>
            <form method="POST" action="{{ route('admin.scorers.destroy-selected') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-bulk-delete-btn disabled class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                    حذف المحدد
                </button>
            </form>
            @if ($scorers->total() > 0)
                <form method="POST" action="{{ route('admin.scorers.destroy-all') }}" onsubmit="return confirm('هل أنت متأكد من حذف جميع الهدافين؟ لا يمكن التراجع عن هذا الإجراء.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">
                        حذف الكل
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.scorers.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                + إضافة هداف
            </a>
        </div>
    </div>

    <x-admin-search-bar
        :action="route('admin.scorers.index')"
        :value="$q ?? ''"
        placeholder="ابحث باسم اللاعب، النادي، أو الموسم..."
    />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-10">
                            <input type="checkbox" data-select-all aria-label="تحديد الكل" class="rounded border-slate-300 text-red-600">
                        </th>
                        <th class="px-4 py-3 text-start">اللاعب</th>
                        <th class="px-4 py-3 text-start">النادي</th>
                        <th class="px-4 py-3 text-center">المباريات</th>
                        <th class="px-4 py-3 text-center">الأهداف</th>
                        <th class="px-4 py-3 text-center">تمريرات حاسمة</th>
                        <th class="px-4 py-3 text-center">ضربات جزاء</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($scorers as $scorer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $scorer->id }}" data-row-checkbox aria-label="تحديد اللاعب" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($scorer->photoUrl())
                                        <img src="{{ $scorer->photoUrl() }}" alt="" class="h-8 w-8 rounded-full object-cover border border-slate-200">
                                    @endif
                                    <span class="font-semibold text-slate-900">{{ $scorer->player_name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $scorer->club->translate('name', 'ar') }}</td>
                            <td class="px-4 py-3 text-center text-slate-600">{{ $scorer->matches_played }}</td>
                            <td class="px-4 py-3 text-center font-extrabold text-red-700">{{ $scorer->goals }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $scorer->assists }}</td>
                            <td class="px-4 py-3 text-center text-slate-500">{{ $scorer->penalties }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.scorers.edit', $scorer) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.scorers.destroy', $scorer) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا الهداف؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-xs text-slate-500">لا يوجد هدافون مسجلون حالياً.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $scorers->links() }}</div>
    </div>
@endsection
