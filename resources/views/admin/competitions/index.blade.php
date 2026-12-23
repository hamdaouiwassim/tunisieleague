@extends('admin.layout')

@section('title', 'البطولات والمسابقات — إدارة TunisieLeague')
@section('heading', 'إدارة البطولات والمسابقات')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">إدارة الدوريات والبطولات والكؤوس المتاحة في الموقع والتطبيق.</p>
        <a href="{{ route('admin.competitions.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
            + إضافة بطولة / مسابقة
        </a>
    </div>

    <x-admin-search-bar
        :action="route('admin.competitions.index')"
        :value="$q ?? ''"
        placeholder="ابحث في البطولات والمسابقات..."
    />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-14">الترتيب</th>
                        <th class="px-4 py-3 text-start">البطولة / المسابقة</th>
                        <th class="px-4 py-3 text-center">النوع</th>
                        <th class="px-4 py-3 text-start">نظام المسابقة</th>
                        <th class="px-4 py-3 text-center">الترتيب العام</th>
                        <th class="px-4 py-3 text-center">المباريات</th>
                        <th class="px-4 py-3 text-center">الحالة</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($competitions as $competition)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center font-bold text-slate-600">{{ $competition->sort_order }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($competition->logoUrl())
                                        <img src="{{ $competition->logoUrl() }}" alt="{{ $competition->name }}" class="h-9 w-9 rounded-lg object-contain border border-slate-200 bg-white p-0.5">
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-base">🏆</span>
                                    @endif
                                    <div>
                                        <span class="block font-bold text-slate-900">{{ $competition->name }}</span>
                                        <span class="text-xs text-slate-400" dir="ltr">{{ $competition->short_name }} • {{ $competition->key }} • /competitions/{{ $competition->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                    {{ $competition->typeLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                <span class="block font-bold text-slate-900">{{ $competition->formatLabel() }}</span>
                                <span class="text-[11px] text-slate-500">
                                    @php
                                        $details = array_filter([
                                            $competition->teams_count ? "{$competition->teams_count} فريق" : null,
                                            $competition->groups_count ? "{$competition->groups_count} مجموعات" : null,
                                            $competition->qualifiers_per_group ? "يتأهل {$competition->qualifiers_per_group}" : null,
                                            $competition->rounds_count ? "{$competition->rounds_count} جولة" : null,
                                            $competition->home_and_away ? 'ذهاب وإياب' : 'مباراة واحدة',
                                        ]);
                                    @endphp
                                    {{ implode(' • ', $details) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($competition->affects_standings)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">يحسب في الترتيب</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-slate-800">
                                <a href="{{ route('admin.matches.index', ['competition' => $competition->key]) }}" class="text-sky-700 hover:underline">
                                    {{ $competition->matches_count }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($competition->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">مفعلة</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">مخفية</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.matches.create', ['competition' => $competition->key]) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">+ إضافة مباراة</a>
                                    <a href="{{ route('admin.competitions.edit', $competition) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.competitions.destroy', $competition) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذه المسابقة؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">لا توجد بطولات أو مسابقات مضافة بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $competitions->links() }}</div>
@endsection
