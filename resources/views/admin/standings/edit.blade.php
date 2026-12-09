@extends('admin.layout')

@section('title', 'جدول الترتيب — إدارة TunisieLeague')
@section('heading', 'تعديل جدول الترتيب يدوياً')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-slate-600">
                تعديل نقاط ونتائج الأندية يدوياً لموسم <strong>{{ $season }}</strong>
                @if ($hasManual)
                    <span class="ms-2 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">وضع التعديل اليدوي مفعل</span>
                @else
                    <span class="ms-2 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">محسوب تلقائياً من المباريات</span>
                @endif
            </p>
        </div>

        @if ($hasManual)
            <form method="POST" action="{{ route('admin.standings.reset') }}" onsubmit="return confirm('هل تريد إلغاء التعديل اليدوي والعودة للحساب التلقائي من المباريات؟')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50">
                    العودة للحساب التلقائي من المباريات
                </button>
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.standings.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                        <tr>
                            <th class="px-3 py-3 text-start">#</th>
                            <th class="px-3 py-3 text-start">النادي</th>
                            <th class="px-2 py-3 text-center">لعب</th>
                            <th class="px-2 py-3 text-center">فوز</th>
                            <th class="px-2 py-3 text-center">تعادل</th>
                            <th class="px-2 py-3 text-center">خسارة</th>
                            <th class="px-2 py-3 text-center">له</th>
                            <th class="px-2 py-3 text-center">عليه</th>
                            <th class="px-2 py-3 text-center">النقاط</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($standings as $idx => $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-bold text-slate-700">
                                    {{ $row['position'] }}
                                    <input type="hidden" name="rows[{{ $idx }}][club_id]" value="{{ $row['club']->id }}">
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <x-club-badge :club="$row['club']" size="sm" />
                                        <span class="font-semibold text-slate-900 whitespace-nowrap">{{ $row['club']->translate('name', 'ar') }}</span>
                                    </div>
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][played]" value="{{ old("rows.{$idx}.played", $row['played']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][won]" value="{{ old("rows.{$idx}.won", $row['won']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][drawn]" value="{{ old("rows.{$idx}.drawn", $row['drawn']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][lost]" value="{{ old("rows.{$idx}.lost", $row['lost']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][gf]" value="{{ old("rows.{$idx}.gf", $row['gf']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="0" name="rows[{{ $idx }}][ga]" value="{{ old("rows.{$idx}.ga", $row['ga']) }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs">
                                </td>
                                <td class="px-2 py-2.5 text-center">
                                    <input type="number" min="-50" name="rows[{{ $idx }}][points]" value="{{ old("rows.{$idx}.points", $row['points']) }}" class="w-16 rounded-lg border border-red-300 bg-red-50/40 px-2 py-1 text-center text-xs font-bold text-slate-900">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-red-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                حفظ الترتيب يدوياً
            </button>
        </div>
    </form>
@endsection
