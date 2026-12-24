@extends('admin.layout')

@section('title', 'المباريات والنتائج — إدارة TunisieLeague')
@section('heading', 'إدارة المباريات والنتائج')

@section('content')
    <div data-bulk-container>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">إضافة المباريات، تحديث النتائج المباشرة والإحصائيات (يتحدث جدول الترتيب
                تلقائياً).</p>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.matches.audit-constraints') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-900 hover:bg-amber-100">
                        فحص قيود الجولات
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.recalculate') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                        إعادة احتساب الترتيب والهدافين
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.matches.destroy-selected') }}" data-bulk-form>
                    @csrf
                    @method('DELETE')
                    <button type="submit" data-bulk-delete-btn disabled
                        class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                        حذف المحدد
                    </button>
                </form>
                @if ($matches->total() > 0)
                    <form method="POST" action="{{ route('admin.matches.destroy-all') }}"
                        onsubmit="return confirm('هل أنت متأكد من حذف جميع المباريات والنتائج؟ لا يمكن التراجع عن هذا الإجراء.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">
                            حذف الكل
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.matches.create', array_filter(['competition' => ($selectedCompetition ?? '') !== '' ? $selectedCompetition : null])) }}"
                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                    + إضافة مباراة
                </a>
            </div>
        </div>

        <x-round-audit-results />

        <form method="GET" action="{{ route('admin.matches.index') }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs">
            <label for="filter-competition" class="text-xs font-bold text-slate-700">المسابقة:</label>
            <select id="filter-competition" name="competition" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800">
                <option value="">كل المسابقات</option>
                @foreach (\App\Models\LeagueMatch::competitionsMap() as $compKey => $compMeta)
                    <option value="{{ $compKey }}" @selected(($selectedCompetition ?? '') === $compKey)>
                        {{ $compMeta['label'] }}
                    </option>
                @endforeach
            </select>

            <label for="filter-round" class="text-xs font-bold text-slate-700">الجولة:</label>
            <select id="filter-round" name="round" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800">
                <option value="">كل الجولات</option>
                @foreach ($rounds as $roundNumber)
                    <option value="{{ $roundNumber }}" @selected($selectedRound === (int) $roundNumber)>
                        الجولة {{ $roundNumber }}
                    </option>
                @endforeach
            </select>
            <x-admin-search-bar
                :action="route('admin.matches.index')"
                :value="$q ?? ''"
                :clear-url="route('admin.matches.index', array_filter(['competition' => ($selectedCompetition ?? '') !== '' ? $selectedCompetition : null, 'round' => $selectedRound]))"
                placeholder="ابحث باسم الفريق أو الموسم..."
                :standalone="false"
            />
            @if ($selectedRound !== null || ($selectedCompetition ?? '') !== '')
                <a href="{{ route('admin.matches.index') }}"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    عرض الكل
                </a>
            @endif
        </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-10">
                            <input type="checkbox" data-select-all aria-label="تحديد الكل" class="rounded border-slate-300 text-red-600">
                        </th>
                        <th class="px-4 py-3 text-start">الجولة</th>
                        <th class="px-4 py-3 text-start">المباراة</th>
                        <th class="px-4 py-3 text-center">النتيجة</th>
                        <th class="px-4 py-3 text-center">الحالة</th>
                        <th class="px-4 py-3 text-start">التوقيت</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($matches as $match)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $match->id }}" data-row-checkbox aria-label="تحديد المباراة" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3 text-xs font-bold text-slate-700">
                                <span>الجولة {{ $match->round }}</span>
                                @if (! $match->isLigue1())
                                    <span class="mt-1 block w-fit rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">
                                        {{ $match->competitionShortLabel() }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                {{ $match->homeClub->translate('name', 'ar') }} <span class="text-slate-400">ضد</span> {{ $match->awayClub->translate('name', 'ar') }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-slate-900">
                                @if ($match->status === 'scheduled')
                                    —
                                @else
                                    <span class="inline-flex items-center gap-1.5"><span>{{ $match->home_score }}</span><span>-</span><span>{{ $match->away_score }}</span></span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($match->status === 'live')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-red-600"></span>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-red-600"></span>
                                            <span data-live-clock data-phase="{{ $match->match_phase }}"
                                                data-started-at="{{ $match->period_started_at?->toIso8601String() }}"
                                                data-first-half-added-time="{{ $match->first_half_added_time ?? 0 }}"
                                                data-added-time="{{ $match->added_time ?? 0 }}"
                                                data-auto-finish="{{ $match->auto_finish ? 'true' : 'false' }}"
                                                data-show-seconds="true">
                                                @if ($match->match_phase === 'halftime')
                                                    استراحة (45')
                                                @else
                                                    {{ $match->currentMinute() }}'
                                                @endif
                                            </span>
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $match->status === 'finished' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ __('messages.results.status.' . $match->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $match->kickoff_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-end">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($match->status === 'scheduled')
                                            <form method="POST" action="{{ route('admin.matches.start', $match) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700">بدء
                                                    المباراة</button>
                                            </form>
                                        @elseif ($match->status === 'live')
                                            @if ($match->match_phase === 'halftime')
                                                <form method="POST" action="{{ route('admin.matches.second-half', $match) }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700">بدء
                                                        الشوط 2</button>
                                                </form>
                                            @elseif ($match->match_phase !== 'second_half')
                                                <form method="POST" action="{{ route('admin.matches.halftime', $match) }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="rounded-lg bg-amber-500 px-2.5 py-1 text-xs font-bold text-white hover:bg-amber-600">استراحة</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.matches.finish', $match) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white hover:bg-slate-800">إنهاء</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.matches.edit', $match) }}"
                                            class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                        <form method="POST" action="{{ route('admin.matches.destroy', $match) }}"
                                            onsubmit="return confirm('هل أنت متأكد من حذف هذه المباراة؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $matches->links() }}</div>
    </div>
@endsection