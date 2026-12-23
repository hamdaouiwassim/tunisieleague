@extends('admin.layout')

@section('title', 'الانتقالات — إدارة TunisieLeague')
@section('heading', 'إدارة سوق الانتقالات')

@section('content')
    <div data-bulk-container>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">إدارة الصفقات الرسمية والإعارات والشائعات.</p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.transfers.destroy-selected') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-bulk-delete-btn disabled class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                    حذف المحدد
                </button>
            </form>
            @if ($transfers->total() > 0)
                <form method="POST" action="{{ route('admin.transfers.destroy-all') }}" onsubmit="return confirm('هل أنت متأكد من حذف جميع الانتقالات؟ لا يمكن التراجع عن هذا الإجراء.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">
                        حذف الكل
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.transfers.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                + إضافة انتقال
            </a>
        </div>
    </div>

    <x-admin-search-bar
        :action="route('admin.transfers.index')"
        :value="$q ?? ''"
        placeholder="ابحث باسم اللاعب أو النادي..."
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
                        <th class="px-4 py-3 text-start">الانتقال</th>
                        <th class="px-4 py-3 text-center">النوع</th>
                        <th class="px-4 py-3 text-center">الحالة</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($transfers as $transfer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $transfer->id }}" data-row-checkbox aria-label="تحديد الانتقال" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-900">{{ $transfer->translate('player_name', 'ar') }}</span>
                                <span class="ms-1 text-xs text-slate-400">({{ __('messages.transfers.positions.' . $transfer->position) }})</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $transfer->fromClubName('ar') }} ← <strong>{{ $transfer->toClubName('ar') }}</strong>
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-slate-600">{{ __('messages.transfers.types.' . $transfer->transfer_type) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $transfer->status === 'official' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ __('messages.transfers.status.' . $transfer->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.transfers.edit', $transfer) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.transfers.destroy', $transfer) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا الانتقال؟')">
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

    <div class="mt-4">{{ $transfers->links() }}</div>
    </div>
@endsection
