@if (session('round_audit_issues'))
    <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 shadow-xs">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h2 class="text-sm font-extrabold text-amber-950">نتائج فحص قيود الجولات والمباريات ({{ count(session('round_audit_issues')) }} جولة بها مخالفات)</h2>
        </div>
        <div class="space-y-3">
            @foreach (session('round_audit_issues') as $issue)
                <div class="rounded-xl border border-amber-200 bg-white p-3.5 text-xs">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold text-slate-900">
                            {{ $issue['competition_label'] }} • {{ $issue['season'] }} • الجولة {{ $issue['round'] }}
                        </span>
                        <a href="{{ $issue['filter_url'] }}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                            عرض مباريات الجولة
                        </a>
                    </div>
                    <ul class="mb-2 list-disc list-inside space-y-0.5 text-red-700 font-semibold">
                        @foreach ($issue['messages'] as $msg)
                            <li>{{ $msg }}</li>
                        @endforeach
                    </ul>
                    @if (! empty($issue['matches']))
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach ($issue['matches'] as $m)
                                <a href="{{ $m['edit_url'] }}" class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-900 hover:bg-amber-100">
                                    <span>تعديل / حذف: {{ $m['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
