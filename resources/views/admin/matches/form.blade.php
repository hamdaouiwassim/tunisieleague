@extends('admin.layout')

@php $isEdit = $match->exists; @endphp

@section('title', ($isEdit ? 'تعديل مباراة' : 'إضافة مباراة') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل المباراة' : 'إضافة مباراة جديدة')

@section('content')
    @if ($isEdit)
        <div
            class="mb-5 max-w-4xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 text-sm">
                <span class="font-bold text-slate-700">التحكم المباشر بالمباراة:</span>
                @if ($match->status === 'live')
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-red-600"></span>
                        <span data-live-clock data-phase="{{ $match->match_phase }}"
                            data-started-at="{{ $match->period_started_at?->toIso8601String() }}"
                            data-first-half-added-time="{{ $match->first_half_added_time ?? 0 }}"
                            data-added-time="{{ $match->added_time ?? 0 }}"
                            data-auto-finish="{{ $match->auto_finish ? 'true' : 'false' }}" data-show-seconds="true">
                            {{ $match->match_phase === 'halftime' ? "استراحة (45')" : $match->currentMinute() . "'" }}
                        </span>
                    </span>
                @else
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                        {{ __('messages.results.status.' . $match->status) }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($match->status === 'scheduled')
                    <form method="POST" action="{{ route('admin.matches.start', $match) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">بدء
                            المباراة (الشوط 1)</button>
                    </form>
                @elseif ($match->status === 'live')
                    @if ($match->match_phase === 'halftime')
                        <form method="POST" action="{{ route('admin.matches.second-half', $match) }}">
                            @csrf
                            <button type="submit"
                                class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">بدء الشوط
                                الثاني</button>
                        </form>
                    @elseif ($match->match_phase !== 'second_half')
                        <form method="POST" action="{{ route('admin.matches.halftime', $match) }}">
                            @csrf
                            <button type="submit"
                                class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">استراحة ما بين
                                الشوطين</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.matches.finish', $match) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">إنهاء
                            المباراة</button>
                    </form>
                @endif
                <button type="submit" form="delete-match-form"
                    onclick="return confirm('هل أنت متأكد من حذف هذه المباراة؟')"
                    class="rounded-lg border border-red-200 bg-white px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-50">
                    حذف المباراة
                </button>
            </div>
        </div>

        <!-- Live Commentary & Action Events -->
        <div class="mb-6 max-w-4xl rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">التعليق المباشر وأحداث المباراة</h2>
                <span class="text-xs text-slate-500">إضافة هدف يحدث النتيجة تلقائياً عند اختيار الفريق</span>
            </div>

            <form method="POST" action="{{ route('admin.matches.events.store', $match) }}"
                class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                @csrf
                <div>
                    <span class="block text-[11px] font-bold text-slate-600 mb-2">إجراءات سريعة:</span>
                    <div class="flex flex-wrap gap-1.5">
                        @php
                            $fastActions = [
                                ['label' => '⚽ هدف', 'type' => 'goal', 'text' => 'هدف! الكرة تسكن الشباك!'],
                                ['label' => '⚽ ضربة جزاء مسجلة', 'type' => 'penalty_goal', 'text' => 'هدف من ضربة جزاء! الكرة تسكن الشباك!'],
                                ['label' => '❌ ضربة جزاء مهدرة', 'type' => 'missed_penalty', 'text' => 'إضاعة ضربة جزاء! الكرة تضيع أمام المرمى.'],
                                ['label' => '🎯 احتساب ضربة جزاء', 'type' => 'penalty', 'text' => 'الحكم يحتسب ضربة جزاء!'],
                                ['label' => '📺 إلغاء هدف بداعي التسلل', 'type' => 'var', 'text' => 'إلغاء هدف بداعي التسلل.'],
                                ['label' => '🟨 ورقة صفراء', 'type' => 'yellow_card', 'text' => 'إشهار البطاقة الصفراء في وجه اللاعب.'],
                                ['label' => '🟥 ورقة حمراء', 'type' => 'red_card', 'text' => 'إشهار البطاقة الحمراء وطرد اللاعب!'],
                                ['label' => '🩹 إصابة', 'type' => 'injury', 'text' => 'توقف اللعب بسبب إصابة أحد اللاعبين.'],
                                ['label' => '🔄 تغيير لاعب بلاعب', 'type' => 'substitution', 'text' => 'تغيير لاعب بلاعب في صفوف الفريق.'],
                            ];
                        @endphp
                        @foreach ($fastActions as $act)
                            <button type="button" data-fast-event-type="{{ $act['type'] }}"
                                data-fast-event-text="{{ $act['text'] }}"
                                class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-800 transition hover:border-red-400 hover:bg-red-50 hover:text-red-700">
                                {{ $act['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">نوع الحدث *</label>
                        <select id="event-type-select" name="event_type" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            @foreach (\App\Models\MatchEvent::EVENT_TYPES as $type => $meta)
                                <option value="{{ $type }}">{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">الدقيقة (مثال: 45 + 1 أو 90 + 3)</label>
                        <div class="flex items-center gap-1.5" dir="ltr">
                            <input type="text" name="minute" value="{{ $match->currentMinute() ?? 1 }}"
                                placeholder="45"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-mono">
                            <span class="text-xs font-bold text-slate-400">+</span>
                            <input type="number" name="added_minute" min="0" max="30" placeholder="0"
                                title="الوقت بدل الضائع"
                                class="w-16 shrink-0 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">الفريق (اختياري)</label>
                        <select id="event-club-select" name="club_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="">— عام —</option>
                            @if ($match->homeClub)
                                <option value="{{ $match->home_club_id }}">{{ $match->homeClub->translate('name', 'ar') }} (مضيف)
                                </option>
                            @endif
                            @if ($match->awayClub)
                                <option value="{{ $match->away_club_id }}">{{ $match->awayClub->translate('name', 'ar') }} (ضيف)
                                </option>
                            @endif
                        </select>
                    </div>
                    <div id="single-player-wrapper">
                        <label for="event-player-select" class="block text-xs font-semibold text-slate-700 mb-1">اسم اللاعب (اختياري)</label>
                        <select id="event-player-select" name="player_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="">— اختر اللاعب —</option>
                            @if (! empty($homeCommentaryPlayers) && $match->homeClub)
                                <optgroup label="{{ $match->homeClub->translate('name', 'ar') }}" data-club-id="{{ $match->home_club_id }}">
                                    @foreach ($homeCommentaryPlayers as $playerValue => $playerLabel)
                                        <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if (! empty($awayCommentaryPlayers) && $match->awayClub)
                                <optgroup label="{{ $match->awayClub->translate('name', 'ar') }}" data-club-id="{{ $match->away_club_id }}">
                                    @foreach ($awayCommentaryPlayers as $playerValue => $playerLabel)
                                        <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                </div>

                <div id="substitution-players-wrapper" class="hidden grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-2">
                    @foreach ([
                        'out' => [
                            'id' => 'event-player-out-select',
                            'name' => 'player_out',
                            'label' => '🔴 اللاعب الخارج (Out)',
                            'placeholder' => '— اختر اللاعب الخارج —',
                            'homeList' => $homeCommentaryPlayers ?? [],
                            'awayList' => $awayCommentaryPlayers ?? [],
                        ],
                        'in' => [
                            'id' => 'event-player-in-select',
                            'name' => 'player_in',
                            'label' => '🟢 اللاعب الداخل (In)',
                            'placeholder' => '— اختر اللاعب الداخل —',
                            'homeList' => $homeSubInPlayers ?? [],
                            'awayList' => $awaySubInPlayers ?? [],
                        ],
                    ] as $subField)
                        <div>
                            <label for="{{ $subField['id'] }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $subField['label'] }}</label>
                            <select id="{{ $subField['id'] }}" name="{{ $subField['name'] }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                <option value="">{{ $subField['placeholder'] }}</option>
                                @if (! empty($subField['homeList']) && $match->homeClub)
                                    <optgroup label="{{ $match->homeClub->translate('name', 'ar') }}" data-club-id="{{ $match->home_club_id }}">
                                        @foreach ($subField['homeList'] as $playerValue => $playerLabel)
                                            <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if (! empty($subField['awayList']) && $match->awayClub)
                                    <optgroup label="{{ $match->awayClub->translate('name', 'ar') }}" data-club-id="{{ $match->away_club_id }}">
                                        @foreach ($subField['awayList'] as $playerValue => $playerLabel)
                                            <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                    @endforeach
                </div>

                <div id="penalty-outcome-wrapper" class="hidden rounded-lg border border-slate-200 bg-white p-3">
                    <span class="block text-xs font-semibold text-slate-700 mb-2">نتيجة ضربة الجزاء:</span>
                    <div class="flex flex-wrap gap-4 text-xs">
                        <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-emerald-700">
                            <input type="radio" name="penalty_outcome" value="scored" class="text-emerald-600">
                            <span>⚽ مسجلة (هدف)</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-red-700">
                            <input type="radio" name="penalty_outcome" value="missed" class="text-red-600">
                            <span>❌ مهدرة (ضائعة)</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-slate-700">
                            <input type="radio" name="penalty_outcome" value="awarded" checked class="text-slate-700">
                            <span>🎯 احتساب فقط</span>
                        </label>
                    </div>
                </div>

                <div id="assist-player-wrapper" class="hidden rounded-lg border border-slate-200 bg-white p-3">
                    <label for="event-assist-select" class="block text-xs font-semibold text-slate-700 mb-1">صاحب التمريرة الحاسمة (Assist - اختياري)</label>
                    <select id="event-assist-select" name="assist_player_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <option value="">— بدون تمريرة حاسمة —</option>
                        @if (! empty($homeCommentaryPlayers) && $match->homeClub)
                            <optgroup label="{{ $match->homeClub->translate('name', 'ar') }}" data-club-id="{{ $match->home_club_id }}">
                                @foreach ($homeCommentaryPlayers as $playerValue => $playerLabel)
                                    <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if (! empty($awayCommentaryPlayers) && $match->awayClub)
                            <optgroup label="{{ $match->awayClub->translate('name', 'ar') }}" data-club-id="{{ $match->away_club_id }}">
                                @foreach ($awayCommentaryPlayers as $playerValue => $playerLabel)
                                    <option value="{{ $playerValue }}">{{ $playerLabel }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">التعليق / تفاصيل الحدث (اختياري)</label>
                    <textarea id="event-description-input" rows="2" name="description"
                        placeholder="اكتب التعليق المباشر أو تفاصيل الحدث (اختياري)..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs"></textarea>
                </div>

                <script>
                    (function () {
                        const typeSelect = document.getElementById('event-type-select');
                        const descInput = document.getElementById('event-description-input');
                        const clubSelect = document.getElementById('event-club-select');
                        const singleWrapper = document.getElementById('single-player-wrapper');
                        const subWrapper = document.getElementById('substitution-players-wrapper');
                        const penaltyWrapper = document.getElementById('penalty-outcome-wrapper');
                        const assistWrapper = document.getElementById('assist-player-wrapper');
                        const assistSelect = document.getElementById('event-assist-select');
                        const playerSelects = [
                            document.getElementById('event-player-select'),
                            document.getElementById('event-player-out-select'),
                            document.getElementById('event-player-in-select'),
                            assistSelect,
                        ].filter(Boolean);
                        const outSelect = document.getElementById('event-player-out-select');
                        const inSelect = document.getElementById('event-player-in-select');

                        const defaultSubText = 'تغيير لاعب بلاعب في صفوف الفريق.';
                        let lastAutoSubText = defaultSubText;

                        const syncSubstitutionVisibility = () => {
                            const isSub = typeSelect?.value === 'substitution';
                            const isPen = typeSelect?.value === 'penalty';
                            const isGoal = typeSelect?.value === 'goal';
                            if (singleWrapper) singleWrapper.classList.toggle('hidden', isSub);
                            if (subWrapper) subWrapper.classList.toggle('hidden', !isSub);
                            if (penaltyWrapper) penaltyWrapper.classList.toggle('hidden', !isPen);
                            if (assistWrapper) assistWrapper.classList.toggle('hidden', !isGoal);
                            if (!isGoal && assistSelect) assistSelect.value = '';
                        };

                        const syncSubstitutionDescription = () => {
                            if (!descInput || typeSelect?.value !== 'substitution') return;
                            const outVal = outSelect?.value?.trim() || '';
                            const inVal = inSelect?.value?.trim() || '';
                            const current = descInput.value.trim();

                            if (current !== '' && current !== defaultSubText && current !== lastAutoSubText) {
                                return;
                            }

                            let nextText = defaultSubText;
                            if (outVal && inVal) {
                                nextText = `تبديل في صفوف الفريق: خروج ${outVal} ودخول ${inVal}.`;
                            } else if (outVal) {
                                nextText = `تبديل في صفوف الفريق: خروج ${outVal}.`;
                            } else if (inVal) {
                                nextText = `تبديل في صفوف الفريق: دخول ${inVal}.`;
                            }
                            descInput.value = nextText;
                            lastAutoSubText = nextText;
                        };

                        document.querySelectorAll('[data-fast-event-type]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                if (typeSelect) typeSelect.value = btn.getAttribute('data-fast-event-type') || 'commentary';
                                syncSubstitutionVisibility();
                                if (descInput) {
                                    descInput.value = btn.getAttribute('data-fast-event-text') || '';
                                    lastAutoSubText = descInput.value;
                                    if (typeSelect?.value === 'substitution') {
                                        syncSubstitutionDescription();
                                        outSelect?.focus();
                                    } else {
                                        descInput.focus();
                                    }
                                }
                            });
                        });

                        typeSelect?.addEventListener('change', syncSubstitutionVisibility);
                        outSelect?.addEventListener('change', syncSubstitutionDescription);
                        inSelect?.addEventListener('change', syncSubstitutionDescription);

                        const syncPlayersByClub = () => {
                            if (!clubSelect) return;
                            const selectedClub = clubSelect.value;
                            playerSelects.forEach((selectEl) => {
                                selectEl.querySelectorAll('optgroup').forEach((group) => {
                                    const matches = !selectedClub || group.getAttribute('data-club-id') === selectedClub;
                                    group.hidden = !matches;
                                    group.disabled = !matches;
                                });
                                const selectedOpt = selectEl.options[selectEl.selectedIndex];
                                if (selectedOpt && selectedOpt.parentElement?.tagName === 'OPTGROUP' && selectedOpt.parentElement.disabled) {
                                    selectEl.value = '';
                                }
                            });
                        };

                        clubSelect?.addEventListener('change', syncPlayersByClub);
                        syncPlayersByClub();
                        syncSubstitutionVisibility();
                    })();
                </script>

                <div class="text-end">
                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700">
                        + إضافة حدث / تعليق
                    </button>
                </div>
            </form>

            @if ($match->events->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($match->events as $event)
                        <div class="py-3 text-xs space-y-3" data-event-row>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-2.5">
                                    <span dir="ltr"
                                        class="inline-flex h-7 min-w-[2.5rem] shrink-0 items-center justify-center rounded-lg bg-slate-900 px-1.5 font-mono font-bold text-white">{{ $event->displayMinute() }}</span>
                                    <div>
                                        <p class="font-bold text-slate-900">
                                            <span>{{ $event->typeIcon() }} {{ $event->typeLabel() }}</span>
                                            @if ($event->club)
                                                <span class="text-slate-500">• {{ $event->club->translate('name', 'ar') }}</span>
                                            @endif
                                            @if ($event->player_name)
                                                <span class="text-red-700">({{ $event->player_name }})</span>
                                            @endif
                                            @if ($event->assist_player_name)
                                                <span class="text-emerald-700">• تمريرة حاسمة: {{ $event->assist_player_name }}</span>
                                            @endif
                                        </p>
                                        @if (filled($event->description))
                                            <p class="mt-0.5 text-slate-700">{{ $event->description }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button type="button" data-toggle-edit-event
                                        class="rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">تعديل</button>
                                    <form method="POST" action="{{ route('admin.matches.events.destroy', [$match, $event]) }}"
                                        onsubmit="return confirm('حذف هذا الحدث؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="rounded border border-red-200 px-2 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                    </form>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.matches.events.update', [$match, $event]) }}"
                                data-edit-event-form class="hidden rounded-xl border border-slate-200 bg-white p-3.5 space-y-3">
                                @csrf
                                @method('PUT')
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">نوع الحدث *</label>
                                        <select name="event_type" data-edit-event-type required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            @foreach (\App\Models\MatchEvent::EVENT_TYPES as $type => $meta)
                                                <option value="{{ $type }}" @selected($event->event_type === $type)>{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">الدقيقة *</label>
                                        <div class="flex items-center gap-1.5" dir="ltr">
                                            <input type="number" name="minute" value="{{ $event->minute }}" min="1" max="130" required
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                                            <span class="font-bold text-slate-400">+</span>
                                            <input type="number" name="added_minute" value="{{ $event->added_minute }}" min="0" max="30" placeholder="0"
                                                class="w-16 shrink-0 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-mono">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">الفريق</label>
                                        <select name="club_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            <option value="">— عام —</option>
                                            @if ($match->homeClub)
                                                <option value="{{ $match->home_club_id }}" @selected((int) $event->club_id === (int) $match->home_club_id)>{{ $match->homeClub->translate('name', 'ar') }} (مضيف)</option>
                                            @endif
                                            @if ($match->awayClub)
                                                <option value="{{ $match->away_club_id }}" @selected((int) $event->club_id === (int) $match->away_club_id)>{{ $match->awayClub->translate('name', 'ar') }} (ضيف)</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">اسم اللاعب</label>
                                        @php
                                            $allPlayerOptions = ($homeCommentaryPlayers ?? []) + ($awayCommentaryPlayers ?? []);
                                        @endphp
                                        <select name="player_name" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            <option value="">— اختر اللاعب —</option>
                                            @if ($event->player_name && ! array_key_exists($event->player_name, $allPlayerOptions))
                                                <option value="{{ $event->player_name }}" selected>{{ $event->player_name }}</option>
                                            @endif
                                            @if (! empty($homeCommentaryPlayers) && $match->homeClub)
                                                <optgroup label="{{ $match->homeClub->translate('name', 'ar') }}">
                                                    @foreach ($homeCommentaryPlayers as $playerValue => $playerLabel)
                                                        <option value="{{ $playerValue }}" @selected($event->player_name === $playerValue)>{{ $playerLabel }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if (! empty($awayCommentaryPlayers) && $match->awayClub)
                                                <optgroup label="{{ $match->awayClub->translate('name', 'ar') }}">
                                                    @foreach ($awayCommentaryPlayers as $playerValue => $playerLabel)
                                                        <option value="{{ $playerValue }}" @selected($event->player_name === $playerValue)>{{ $playerLabel }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                    </div>
                                </div>

                                <div data-edit-assist-wrapper class="{{ $event->event_type === 'goal' ? '' : 'hidden' }}">
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">صاحب التمريرة الحاسمة (Assist - اختياري)</label>
                                    <select name="assist_player_name" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">— بدون تمريرة حاسمة —</option>
                                        @if ($event->assist_player_name && ! array_key_exists($event->assist_player_name, $allPlayerOptions))
                                            <option value="{{ $event->assist_player_name }}" selected>{{ $event->assist_player_name }}</option>
                                        @endif
                                        @if (! empty($homeCommentaryPlayers) && $match->homeClub)
                                            <optgroup label="{{ $match->homeClub->translate('name', 'ar') }}">
                                                @foreach ($homeCommentaryPlayers as $playerValue => $playerLabel)
                                                    <option value="{{ $playerValue }}" @selected($event->assist_player_name === $playerValue)>{{ $playerLabel }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                        @if (! empty($awayCommentaryPlayers) && $match->awayClub)
                                            <optgroup label="{{ $match->awayClub->translate('name', 'ar') }}">
                                                @foreach ($awayCommentaryPlayers as $playerValue => $playerLabel)
                                                    <option value="{{ $playerValue }}" @selected($event->assist_player_name === $playerValue)>{{ $playerLabel }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">التعليق / تفاصيل الحدث (اختياري)</label>
                                    <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">{{ $event->description }}</textarea>
                                </div>

                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" data-cancel-edit-event class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">إلغاء</button>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800">حفظ التعديل</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        document.querySelectorAll('[data-event-row]').forEach((row) => {
                            const form = row.querySelector('[data-edit-event-form]');
                            const toggleBtn = row.querySelector('[data-toggle-edit-event]');
                            const cancelBtn = row.querySelector('[data-cancel-edit-event]');
                            const typeSel = row.querySelector('[data-edit-event-type]');
                            const assistWrap = row.querySelector('[data-edit-assist-wrapper]');

                            toggleBtn?.addEventListener('click', () => form?.classList.toggle('hidden'));
                            cancelBtn?.addEventListener('click', () => form?.classList.add('hidden'));
                            typeSel?.addEventListener('change', () => {
                                const isGoal = typeSel.value === 'goal';
                                assistWrap?.classList.toggle('hidden', !isGoal);
                            });
                        });
                    });
                </script>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('admin.matches.update', $match) : route('admin.matches.store') }}"
        class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المسابقة *</label>
                <select id="match-competition-select" name="competition" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (\App\Models\LeagueMatch::competitionsMap() as $compKey => $compMeta)
                        <option value="{{ $compKey }}" @selected(old('competition', $match->competition ?? 'ligue_1') === $compKey)>
                            {{ $compMeta['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الموسم *</label>
                <input id="match-season-input" type="text" name="season" value="{{ old('season', $match->season ?? '2025-2026') }}" required
                    dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الجولة *</label>
                <input id="match-round-input" type="number" name="round" value="{{ old('round', $match->round ?? 15) }}" required min="1" max="50"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">تاريخ وتوقيت المباراة *</label>
                <input type="datetime-local" name="kickoff_at"
                    value="{{ old('kickoff_at', optional($match->kickoff_at)->format('Y-m-d\TH:i')) }}" required dir="ltr"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div id="round-capacity-notice" class="hidden rounded-xl border px-4 py-2.5 text-xs font-semibold"></div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_auto_1fr] sm:items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الفريق المضيف *</label>
                <select name="home_club_id" id="home-club-select" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" data-stadium="{{ $c->stadium['ar'] ?? '' }}" @selected(old('home_club_id', $match->home_club_id) == $c->id)>{{ $c->translate('name', 'ar') }}{{ $c->is_foreign ? ' (أجنبي)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-center">
                <button type="button" id="swap-sides-btn"
                    class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100"
                    title="تبديل الفريقين">
                    ⇄ تبديل الفريقين
                </button>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الفريق الضيف *</label>
                <select name="away_club_id" id="away-club-select" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('away_club_id', $match->away_club_id) == $c->id)>
                            {{ $c->translate('name', 'ar') }}{{ $c->is_foreign ? ' (أجنبي)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الحالة *</label>
                <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['scheduled', 'live', 'finished'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $match->status) === $st)>
                            {{ __('messages.results.status.' . $st) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">أهداف المضيف</label>
                <input type="number" name="home_score" value="{{ old('home_score', $match->home_score) }}" min="0"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">أهداف الضيف</label>
                <input type="number" name="away_score" value="{{ old('away_score', $match->away_score) }}" min="0"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الدقيقة (للمباشر)</label>
                <input type="number" name="minute"
                    value="{{ old('minute', $match->status === 'live' ? $match->currentMinute() : $match->minute) }}"
                    min="1" max="130" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">بدل الضائع — الشوط الأول (دقائق)</label>
                <input type="number" name="first_half_added_time" value="{{ old('first_half_added_time', $match->first_half_added_time ?? 0) }}" min="0"
                    max="30" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">بدل الضائع — الشوط الثاني (دقائق)</label>
                <input type="number" name="added_time" value="{{ old('added_time', $match->added_time ?? 0) }}" min="0"
                    max="30" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="auto_finish" value="1" @checked(old('auto_finish', $match->exists ? $match->auto_finish : true)) class="rounded border-slate-300 text-red-600">
                    <span>إنهاء تلقائي عند 90 + بدل الضائع</span>
                </label>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">الملعب (اختياري — تلقائي من ملعب
                المضيف)</label>
            <input type="text" id="match-venue-input" name="venue[ar]"
                value="{{ old('venue.ar', $match->venue['ar'] ?? '') }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                placeholder="تلقائي من ملعب الفريق المضيف">
        </div>

        <!-- Man of the Match -->
        @php
            $motmClubId = old('man_of_the_match_club_id', $match->man_of_the_match_club_id);
            $motmName = old('man_of_the_match', $match->man_of_the_match);
            $homeClubIdForMotm = old('home_club_id', $match->home_club_id ?? $clubs->first()?->id);
            $awayClubIdForMotm = old('away_club_id', $match->away_club_id ?? $clubs->skip(1)->first()?->id);
            $motmCandidates = collect();
            $participatingMotmIds = $participatingMotmIds ?? [];
            if ($motmClubId) {
                $motmCandidates = collect($clubMembersByClub[$motmClubId] ?? [])->map(fn ($p) => array_merge($p, ['club_id' => $motmClubId]));
            } else {
                $motmCandidates = collect($clubMembersByClub[$homeClubIdForMotm] ?? [])
                    ->map(fn ($p) => array_merge($p, ['club_id' => $homeClubIdForMotm]))
                    ->merge(
                        collect($clubMembersByClub[$awayClubIdForMotm] ?? [])
                            ->map(fn ($p) => array_merge($p, ['club_id' => $awayClubIdForMotm]))
                    );
            }
            if (! empty($participatingMotmIds)) {
                $motmCandidates = $motmCandidates->filter(fn ($p) => in_array((int) $p['id'], $participatingMotmIds, true))->values();
            }
        @endphp
        <div class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-800 mb-1">⭐ رجل المباراة (اختياري)</label>
                    <select name="man_of_the_match" id="motm-player-select"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">— اختر اللاعب من قاعدة البيانات —</option>
                        @foreach ($motmCandidates as $p)
                            @if (($p['member_type'] ?? 'player') === 'player')
                                <option value="{{ $p['name'] }}" data-club-id="{{ $p['club_id'] }}" @selected($motmName === $p['name'])>
                                    {{ !empty($p['squad_number']) ? "#{$p['squad_number']} " : '' }}{{ $p['name'] }}{{ !empty($p['role']) ? " ({$p['role']})" : '' }}
                                </option>
                            @endif
                        @endforeach
                        @if ($motmName && ! $motmCandidates->contains('name', $motmName))
                            <option value="{{ $motmName }}" selected>{{ $motmName }}</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-800 mb-1">نادي رجل المباراة (اختياري)</label>
                    <select name="man_of_the_match_club_id" id="motm-club-select"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">— اختر النادي —</option>
                        @foreach ($clubs as $c)
                            <option value="{{ $c->id }}" @selected($motmClubId == $c->id)>{{ $c->translate('name', 'ar') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($isEdit && ! empty($motmVotes))
                <div class="border-t border-amber-200/80 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <span class="text-xs font-extrabold text-amber-950">
                            تصويت الجمهور لرجل المباراة ({{ $motmVotes['total_votes'] }} صوت)
                            @if ($motmVotes['voting_open'])
                                <span class="mr-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">مفتوح</span>
                            @else
                                <span class="mr-1 rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">مغلق</span>
                            @endif
                        </span>
                        @if ($motmVotes['total_votes'] > 0)
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="submit" form="adopt-motm-form"
                                    class="rounded-lg bg-amber-500 px-3 py-1 text-[11px] font-bold text-slate-950 hover:bg-amber-400">
                                    ✓ اعتماد المتصدر كرجل المباراة
                                </button>
                                <button type="submit" form="reset-motm-form"
                                    onclick="return confirm('هل تريد حذف جميع أصوات الجمهور لهذه المباراة؟')"
                                    class="rounded-lg border border-red-200 bg-white px-3 py-1 text-[11px] font-bold text-red-700 hover:bg-red-50">
                                    إعادة تعيين الأصوات
                                </button>
                            </div>
                        @endif
                    </div>
                    @php
                        $votedCandidates = collect($motmVotes['candidates'])->filter(fn ($c) => $c['votes'] > 0)->take(5);
                    @endphp
                    @if ($votedCandidates->isEmpty())
                        <p class="text-[11px] text-slate-500">لا توجد أصوات مسجلة من الجمهور لهذه المباراة بعد.</p>
                    @else
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($votedCandidates as $vc)
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-slate-900">{{ $vc['name'] }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ $vc['club_name'] }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-900" dir="ltr">
                                        {{ $vc['votes'] }} ({{ $vc['percentage'] }}%)
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <hr class="border-slate-200">

        <!-- Match Squads & Formations -->
        @php
            $formations = \App\Models\LeagueMatch::FORMATIONS;
            $homeStarters = collect(old('home_squad.starters', $match->home_squad['starters'] ?? []))->map(fn($id) => (int) $id)->all();
            $homeSubs = collect(old('home_squad.substitutes', $match->home_squad['substitutes'] ?? []))->map(fn($id) => (int) $id)->all();
            $homeCaptainId = old('home_squad.captain_id', $match->home_squad['captain_id'] ?? null);
            $homeCaptainId = is_numeric($homeCaptainId) ? (int) $homeCaptainId : null;
            $awayStarters = collect(old('away_squad.starters', $match->away_squad['starters'] ?? []))->map(fn($id) => (int) $id)->all();
            $awaySubs = collect(old('away_squad.substitutes', $match->away_squad['substitutes'] ?? []))->map(fn($id) => (int) $id)->all();
            $awayCaptainId = old('away_squad.captain_id', $match->away_squad['captain_id'] ?? null);
            $awayCaptainId = is_numeric($awayCaptainId) ? (int) $awayCaptainId : null;
        @endphp
        <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4" id="match-squads-builder">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-extrabold text-slate-800">تشكيلة الفريقين والخطة التكتيكية</h3>
                    <p class="text-[11px] text-slate-500">اختر الخطة واللاعبين الأساسيين والاحتياطيين لكل فريق من قائمة أعضاء النادي</p>
                </div>
                <a href="{{ route('admin.members.index') }}" target="_blank"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                    إدارة لاعبي الأندية ↗
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach (['home' => ['title' => 'الفريق المضيف', 'formation' => old('home_formation', $match->home_formation), 'starters' => $homeStarters, 'subs' => $homeSubs], 'away' => ['title' => 'الفريق الضيف', 'formation' => old('away_formation', $match->away_formation), 'starters' => $awayStarters, 'subs' => $awaySubs]] as $side => $cfg)
                    <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4" data-squad-panel="{{ $side }}">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-extrabold text-slate-900" data-squad-club-title="{{ $side }}">{{ $cfg['title'] }}</h4>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700" data-squad-counter="{{ $side }}">
                                أساسي: {{ count($cfg['starters']) }} | احتياط: {{ count($cfg['subs']) }}
                            </span>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">الخطة التكتيكية (Formation)</label>
                            <select name="{{ $side }}_formation" id="{{ $side }}-formation-select"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs" dir="ltr">
                                <option value="">— اختر الخطة —</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation }}" @selected($cfg['formation'] === $formation)>{{ $formation }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">قائد الفريق (Captain)</label>
                            <select name="{{ $side }}_squad[captain_id]" id="{{ $side }}-captain-select"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                <option value="">— اختر القائد —</option>
                            </select>
                        </div>

                        <div>
                            <p class="mb-1.5 text-[11px] font-bold text-emerald-700">التشكيلة الأساسية (Starters)</p>
                            <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-2"
                                data-squad-list="{{ $side }}" data-squad-role="starters"></div>
                        </div>

                        <div>
                            <p class="mb-1.5 text-[11px] font-bold text-amber-700">دكة البدلاء (Substitutes)</p>
                            <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-2"
                                data-squad-list="{{ $side }}" data-squad-role="substitutes"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <hr class="border-slate-200">

        <!-- Match Statistics -->
        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-extrabold text-slate-700">إحصائيات المباراة (المضيف - الضيف)</h3>
                <div class="flex items-center gap-1 rounded-lg bg-slate-200/80 p-1" role="tablist">
                    <button type="button" data-admin-stats-tab="full"
                        class="admin-stats-tab-btn rounded-md bg-white px-2.5 py-1 text-xs font-bold text-slate-900 shadow-xs transition">
                        المباراة كاملة
                    </button>
                    <button type="button" data-admin-stats-tab="first_half"
                        class="admin-stats-tab-btn rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                        الشوط الأول
                    </button>
                    <button type="button" data-admin-stats-tab="second_half"
                        class="admin-stats-tab-btn rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                        الشوط الثاني
                    </button>
                </div>
            </div>
            <p class="text-[11px] text-slate-500">يمكنك إدخال إحصائيات كل شوط على حدة، وإذا تُركت حقول المباراة كاملة فارغة تُحسب تلقائياً من الشوطين.</p>
            @php
                $statFields = __('messages.results.stats_labels');
                $statScopes = [
                    'full' => ['prefix' => 'stats', 'dot' => 'stats', 'data' => $match->stats ?? []],
                    'first_half' => ['prefix' => 'stats[first_half]', 'dot' => 'stats.first_half', 'data' => $match->stats['first_half'] ?? []],
                    'second_half' => ['prefix' => 'stats[second_half]', 'dot' => 'stats.second_half', 'data' => $match->stats['second_half'] ?? []],
                ];
            @endphp
            @foreach ($statScopes as $scopeKey => $scope)
                <div data-admin-stats-panel="{{ $scopeKey }}" class="{{ $scopeKey === 'full' ? '' : 'hidden ' }}grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($statFields as $key => $label)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-white p-3 border border-slate-200">
                            <span class="text-xs font-semibold text-slate-700">{{ $label }}</span>
                            <div class="flex items-center gap-2">
                                <input type="number" min="0" name="{{ $scope['prefix'] }}[{{ $key }}][home]"
                                    value="{{ old("{$scope['dot']}.{$key}.home", $scope['data'][$key]['home'] ?? '') }}" placeholder="مضيف"
                                    class="w-16 rounded-md border border-slate-300 px-2 py-1 text-center text-xs">
                                <span class="text-slate-400 text-xs">-</span>
                                <input type="number" min="0" name="{{ $scope['prefix'] }}[{{ $key }}][away]"
                                    value="{{ old("{$scope['dot']}.{$key}.away", $scope['data'][$key]['away'] ?? '') }}" placeholder="ضيف"
                                    class="w-16 rounded-md border border-slate-300 px-2 py-1 text-center text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <script>
                (function () {
                    const buttons = document.querySelectorAll('.admin-stats-tab-btn');
                    const panels = document.querySelectorAll('[data-admin-stats-panel]');
                    buttons.forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const target = btn.getAttribute('data-admin-stats-tab');
                            buttons.forEach((b) => {
                                const active = b === btn;
                                b.classList.toggle('bg-white', active);
                                b.classList.toggle('text-slate-900', active);
                                b.classList.toggle('font-bold', active);
                                b.classList.toggle('shadow-xs', active);
                                b.classList.toggle('text-slate-600', !active);
                                b.classList.toggle('font-semibold', !active);
                            });
                            panels.forEach((p) => {
                                p.classList.toggle('hidden', p.getAttribute('data-admin-stats-panel') !== target);
                            });
                        });
                    });
                })();
            </script>
        </div>

        <!-- Goal Scorers Builder -->
        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-extrabold text-slate-700">مسجلو الأهداف</h3>
                <button type="button" id="add-scorer-btn"
                    class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                    + إضافة هدف
                </button>
            </div>
            @php
                $existingScorers = old('scorers_rows', collect($match->scorers ?? [])->map(fn($s) => [
                    'player' => is_array($s['player'] ?? null) ? ($s['player']['ar'] ?? $s['player']['en'] ?? '') : ($s['player'] ?? ''),
                    'minute' => $s['minute'] ?? '',
                    'team' => $s['team'] ?? 'home',
                ])->toArray());
            @endphp
            <div id="scorers-list" class="space-y-2">
                @foreach ($existingScorers as $idx => $s)
                    <div class="scorer-row grid grid-cols-1 gap-2 sm:grid-cols-[1fr_90px_120px_auto] items-center">
                        <input type="text" name="scorers_rows[{{ $idx }}][player]" value="{{ $s['player'] ?? '' }}"
                            placeholder="اسم المسجل" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        <input type="number" min="1" max="130" name="scorers_rows[{{ $idx }}][minute]"
                            value="{{ $s['minute'] ?? '' }}" placeholder="الدقيقة"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <select name="scorers_rows[{{ $idx }}][team]"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                            <option value="home" @selected(($s['team'] ?? 'home') === 'home')>المضيف</option>
                            <option value="away" @selected(($s['team'] ?? 'home') === 'away')>الضيف</option>
                        </select>
                        <button type="button" onclick="this.closest('.scorer-row').remove()"
                            class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            document.getElementById('add-scorer-btn')?.addEventListener('click', function () {
                const list = document.getElementById('scorers-list');
                const idx = Date.now();
                const row = document.createElement('div');
                row.className = 'scorer-row grid grid-cols-1 gap-2 sm:grid-cols-[1fr_90px_120px_auto] items-center';
                row.innerHTML = `
                                            <input type="text" name="scorers_rows[${idx}][player]" placeholder="اسم المسجل" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                            <input type="number" min="1" max="130" name="scorers_rows[${idx}][minute]" placeholder="الدقيقة" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            <select name="scorers_rows[${idx}][team]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                <option value="home">المضيف</option>
                                                <option value="away">الضيف</option>
                                            </select>
                                            <button type="button" onclick="this.closest('.scorer-row').remove()" class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                        `;
                list.appendChild(row);
            });

            (function () {
                const homeSelect = document.getElementById('home-club-select');
                const awaySelect = document.getElementById('away-club-select');
                const venueInput = document.getElementById('match-venue-input');
                const swapBtn = document.getElementById('swap-sides-btn');
                if (!homeSelect || !venueInput) return;

                let lastStadium = homeSelect.options[homeSelect.selectedIndex]?.getAttribute('data-stadium') || '';
                const updateVenueFromHome = () => {
                    const nextStadium = homeSelect.options[homeSelect.selectedIndex]?.getAttribute('data-stadium') || '';
                    const currentVal = venueInput.value.trim();
                    if (currentVal === '' || currentVal === lastStadium) {
                        venueInput.value = nextStadium;
                    }
                    lastStadium = nextStadium;
                };

                homeSelect.addEventListener('change', updateVenueFromHome);

                swapBtn?.addEventListener('click', () => {
                    if (!awaySelect) return;
                    const tmpClub = homeSelect.value;
                    homeSelect.value = awaySelect.value;
                    awaySelect.value = tmpClub;
                    updateVenueFromHome();

                    const homeScore = document.querySelector('input[name="home_score"]');
                    const awayScore = document.querySelector('input[name="away_score"]');
                    if (homeScore && awayScore) {
                        const tmpScore = homeScore.value;
                        homeScore.value = awayScore.value;
                        awayScore.value = tmpScore;
                    }

                    document.querySelectorAll('input[name^="stats["][name$="[home]"]').forEach((homeInput) => {
                        const awayName = homeInput.name.replace('[home]', '[away]');
                        const awayInput = document.querySelector(`input[name="${awayName}"]`);
                        if (awayInput) {
                            const tmp = homeInput.value;
                            homeInput.value = awayInput.value;
                            awayInput.value = tmp;
                        }
                    });

                    document.querySelectorAll('select[name^="scorers_rows["][name$="[team]"]').forEach((teamSelect) => {
                        teamSelect.value = teamSelect.value === 'home' ? 'away' : 'home';
                    });

                    if (typeof window.__swapSquadSides === 'function') {
                        window.__swapSquadSides();
                    }
                });
            })();

            (function () {
                const membersByClub = @json($clubMembersByClub ?? []);
                const homeSelect = document.getElementById('home-club-select');
                const awaySelect = document.getElementById('away-club-select');
                if (!homeSelect || !awaySelect) return;

                const state = {
                    home: {
                        starters: new Set(@json($homeStarters)),
                        substitutes: new Set(@json($homeSubs)),
                        captainId: @json($homeCaptainId),
                    },
                    away: {
                        starters: new Set(@json($awayStarters)),
                        substitutes: new Set(@json($awaySubs)),
                        captainId: @json($awayCaptainId),
                    },
                };

                const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));

                const updateCounter = (side) => {
                    const el = document.querySelector(`[data-squad-counter="${side}"]`);
                    if (!el) return;
                    el.textContent = `أساسي: ${state[side].starters.size} | احتياط: ${state[side].substitutes.size}`;
                };

                const renderRoleList = (side, role, players) => {
                    const container = document.querySelector(`[data-squad-list="${side}"][data-squad-role="${role}"]`);
                    if (!container) return;

                    if (players.length === 0) {
                        container.innerHTML = '<p class="py-2 text-center text-[11px] text-slate-400">لا يوجد لاعبون مسجلون لهذا النادي حالياً.</p>';
                        return;
                    }

                    const listPlayers = role === 'substitutes'
                        ? players.filter((p) => !state[side].starters.has(p.id))
                        : players;

                    if (listPlayers.length === 0) {
                        container.innerHTML = '<p class="py-2 text-center text-[11px] text-slate-400">جميع اللاعبين مختارون في التشكيلة الأساسية.</p>';
                        return;
                    }

                    container.innerHTML = listPlayers.map((p) => {
                        const checked = state[side][role].has(p.id) ? 'checked' : '';
                        const numBadge = p.squad_number ? `<span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded bg-slate-800 font-mono text-[10px] font-bold text-white">${escapeHtml(p.squad_number)}</span>` : '';
                        const roleText = p.role ? `<span class="text-[10px] text-slate-500">(${escapeHtml(p.role)})</span>` : '';
                        return `
                            <label class="flex cursor-pointer items-center justify-between gap-2 rounded-md bg-white px-2.5 py-1.5 text-xs hover:bg-slate-100 border border-slate-100">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="${side}_squad[${role}][]" value="${p.id}" ${checked}
                                        data-squad-side="${side}" data-squad-role="${role}" data-member-id="${p.id}"
                                        class="rounded border-slate-300 text-red-600">
                                    ${numBadge}
                                    <span class="font-semibold text-slate-800">${escapeHtml(p.name)}</span>
                                </span>
                                ${roleText}
                            </label>
                        `;
                    }).join('');
                };

                const renderCaptainSelect = (side, players) => {
                    const captainSelect = document.getElementById(`${side}-captain-select`);
                    if (!captainSelect) return;

                    const starterPlayers = players.filter((p) => state[side].starters.has(p.id));
                    if (state[side].captainId && !state[side].starters.has(Number(state[side].captainId))) {
                        state[side].captainId = null;
                    }

                    const selectedCap = state[side].captainId;
                    const placeholder = starterPlayers.length === 0 ? '— اختر الأساسيين أولاً —' : '— اختر القائد —';
                    captainSelect.innerHTML = `<option value="">${placeholder}</option>` + starterPlayers.map((p) => {
                        const num = p.squad_number ? `#${escapeHtml(p.squad_number)} ` : '';
                        const role = p.role ? ` (${escapeHtml(p.role)})` : '';
                        const sel = selectedCap && Number(selectedCap) === Number(p.id) ? 'selected' : '';
                        return `<option value="${p.id}" ${sel}>${num}${escapeHtml(p.name)}${role}</option>`;
                    }).join('');
                };

                const renderSide = (side) => {
                    const clubSelect = side === 'home' ? homeSelect : awaySelect;
                    const clubId = clubSelect.value;
                    const clubName = clubSelect.options[clubSelect.selectedIndex]?.text?.trim() || (side === 'home' ? 'الفريق المضيف' : 'الفريق الضيف');
                    const titleEl = document.querySelector(`[data-squad-club-title="${side}"]`);
                    if (titleEl) {
                        titleEl.textContent = `${side === 'home' ? 'المضيف' : 'الضيف'}: ${clubName}`;
                    }

                    const players = membersByClub[clubId] || [];

                    renderCaptainSelect(side, players);
                    ['starters', 'substitutes'].forEach((role) => renderRoleList(side, role, players));

                    updateCounter(side);
                };

                document.getElementById('match-squads-builder')?.addEventListener('change', (e) => {
                    const cb = e.target;
                    if (!cb.matches('input[type="checkbox"][data-squad-side]')) return;

                    const side = cb.getAttribute('data-squad-side');
                    const role = cb.getAttribute('data-squad-role');
                    const otherRole = role === 'starters' ? 'substitutes' : 'starters';
                    const memberId = parseInt(cb.getAttribute('data-member-id'), 10);

                    if (cb.checked) {
                        state[side][role].add(memberId);
                        if (state[side][otherRole].has(memberId)) {
                            state[side][otherRole].delete(memberId);
                            const otherCb = document.querySelector(`input[data-squad-side="${side}"][data-squad-role="${otherRole}"][data-member-id="${memberId}"]`);
                            if (otherCb) otherCb.checked = false;
                        }
                    } else {
                        state[side][role].delete(memberId);
                    }

                    if (role === 'starters') {
                        const clubId = (side === 'home' ? homeSelect : awaySelect).value;
                        const players = membersByClub[clubId] || [];
                        renderCaptainSelect(side, players);
                        renderRoleList(side, 'substitutes', players);
                    }

                    updateCounter(side);
                });

                ['home', 'away'].forEach((side) => {
                    document.getElementById(`${side}-captain-select`)?.addEventListener('change', (e) => {
                        const val = e.target.value;
                        state[side].captainId = val ? parseInt(val, 10) : null;
                    });
                });

                homeSelect.addEventListener('change', () => {
                    state.home.starters.clear();
                    state.home.substitutes.clear();
                    state.home.captainId = null;
                    renderSide('home');
                });

                awaySelect.addEventListener('change', () => {
                    state.away.starters.clear();
                    state.away.substitutes.clear();
                    state.away.captainId = null;
                    renderSide('away');
                });

                window.__swapSquadSides = () => {
                    const homeForm = document.getElementById('home-formation-select');
                    const awayForm = document.getElementById('away-formation-select');
                    if (homeForm && awayForm) {
                        const tmpF = homeForm.value;
                        homeForm.value = awayForm.value;
                        awayForm.value = tmpF;
                    }
                    const tmpState = state.home;
                    state.home = state.away;
                    state.away = tmpState;
                    renderSide('home');
                    renderSide('away');
                };

                renderSide('home');
                renderSide('away');
            })();

            (function () {
                const membersByClub = @json($clubMembersByClub ?? []);
                const motmPlayerSelect = document.getElementById('motm-player-select');
                const motmClubSelect = document.getElementById('motm-club-select');
                const homeSelect = document.getElementById('home-club-select');
                const awaySelect = document.getElementById('away-club-select');
                const participatingMotmIds = new Set(@json($participatingMotmIds ?? []));
                if (!motmPlayerSelect || !motmClubSelect) return;

                const renderMotmPlayers = (preserveCurrent = true) => {
                    const currentVal = preserveCurrent ? motmPlayerSelect.value : '';
                    const selectedClubId = motmClubSelect.value;
                    const clubIds = selectedClubId
                        ? [selectedClubId]
                        : [homeSelect?.value, awaySelect?.value].filter(Boolean);

                    motmPlayerSelect.innerHTML = '<option value="">— اختر اللاعب من قاعدة البيانات —</option>';

                    const seen = new Set();
                    clubIds.forEach((cid) => {
                        (membersByClub[cid] || [])
                            .filter((m) => (m.member_type || 'player') === 'player' && (participatingMotmIds.size === 0 || participatingMotmIds.has(Number(m.id))))
                            .forEach((m) => {
                                if (seen.has(m.name)) return;
                                seen.add(m.name);
                                const opt = document.createElement('option');
                                opt.value = m.name;
                                opt.dataset.clubId = cid;
                                opt.textContent = `${m.squad_number ? '#' + m.squad_number + ' ' : ''}${m.name}${m.role ? ' (' + m.role + ')' : ''}`;
                                if (currentVal && currentVal === m.name) {
                                    opt.selected = true;
                                }
                                motmPlayerSelect.appendChild(opt);
                            });
                    });

                    if (currentVal && !seen.has(currentVal)) {
                        const fallback = document.createElement('option');
                        fallback.value = currentVal;
                        fallback.textContent = currentVal;
                        fallback.selected = true;
                        motmPlayerSelect.appendChild(fallback);
                    }
                };

                motmClubSelect.addEventListener('change', () => renderMotmPlayers(false));
                homeSelect?.addEventListener('change', () => {
                    if (!motmClubSelect.value) renderMotmPlayers(true);
                });
                awaySelect?.addEventListener('change', () => {
                    if (!motmClubSelect.value) renderMotmPlayers(true);
                });
                motmPlayerSelect.addEventListener('change', () => {
                    const selectedOpt = motmPlayerSelect.options[motmPlayerSelect.selectedIndex];
                    const cid = selectedOpt?.dataset?.clubId;
                    if (cid) {
                        motmClubSelect.value = cid;
                    }
                });
            })();

            (function () {
                const roundUsage = @json($roundUsage ?? ['used_clubs' => [], 'counts' => [], 'max_per_round' => []]);
                const compSelect = document.getElementById('match-competition-select');
                const seasonInput = document.getElementById('match-season-input');
                const roundInput = document.getElementById('match-round-input');
                const homeSelect = document.getElementById('home-club-select');
                const awaySelect = document.getElementById('away-club-select');
                const notice = document.getElementById('round-capacity-notice');
                const isEdit = @json($isEdit);
                if (!compSelect || !seasonInput || !roundInput || !homeSelect || !awaySelect) return;

                const syncUnplayedClubs = () => {
                    const comp = compSelect.value || 'ligue_1';
                    const season = (seasonInput.value || '').trim();
                    const round = parseInt(roundInput.value || '0', 10) || 0;
                    const maxMatches = roundUsage.max_per_round?.[comp] || 0;
                    const key = `${comp}|${season}|${round}`;
                    const usedSet = new Set((roundUsage.used_clubs?.[key] || []).map(String));
                    const count = roundUsage.counts?.[key] || 0;

                    if (notice) {
                        if (maxMatches > 0 && round > 0) {
                            notice.classList.remove('hidden');
                            const isFull = count >= maxMatches;
                            notice.className = isFull
                                ? 'rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-800'
                                : 'rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-semibold text-slate-700';
                            notice.textContent = isFull
                                ? `اكتملت الجولة ${round} (${count} / ${maxMatches} مباريات) — لا يمكن إضافة مباراة أخرى في هذه الجولة.`
                                : `المباريات المسجلة في الجولة ${round}: ${count} / ${maxMatches} (تظهر الأندية غير المرتبطة بمباراة في هذه الجولة فقط).`;
                        } else {
                            notice.classList.add('hidden');
                        }
                    }

                    const applyFilter = (selectEl, otherValue) => {
                        Array.from(selectEl.options).forEach((opt) => {
                            if (!opt.value) return;
                            const blockedByRound = maxMatches > 0 && usedSet.has(opt.value);
                            const blockedByOther = otherValue && opt.value === otherValue;
                            const hidden = blockedByRound || blockedByOther;
                            opt.hidden = hidden;
                            opt.disabled = hidden;
                        });
                    };

                    applyFilter(homeSelect, '');
                    if (!isEdit && homeSelect.options[homeSelect.selectedIndex]?.disabled) {
                        const firstAvailable = Array.from(homeSelect.options).find((o) => o.value && !o.disabled);
                        homeSelect.value = firstAvailable ? firstAvailable.value : '';
                    }

                    applyFilter(awaySelect, homeSelect.value);
                    if (!isEdit && awaySelect.options[awaySelect.selectedIndex]?.disabled) {
                        const firstAvailable = Array.from(awaySelect.options).find((o) => o.value && !o.disabled);
                        awaySelect.value = firstAvailable ? firstAvailable.value : '';
                    }

                    applyFilter(homeSelect, awaySelect.value);
                };

                compSelect.addEventListener('change', syncUnplayedClubs);
                seasonInput.addEventListener('input', syncUnplayedClubs);
                roundInput.addEventListener('input', syncUnplayedClubs);
                homeSelect.addEventListener('change', syncUnplayedClubs);
                awaySelect.addEventListener('change', syncUnplayedClubs);
                syncUnplayedClubs();
            })();
        </script>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                    {{ $isEdit ? 'تحديث المباراة' : 'حفظ المباراة' }}
                </button>
                <a href="{{ route('admin.matches.index') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
            </div>
            @if ($isEdit)
                <button type="submit" form="delete-match-form"
                    onclick="return confirm('هل أنت متأكد من حذف هذه المباراة؟')"
                    class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-bold text-red-700 hover:bg-red-50">
                    حذف المباراة
                </button>
            @endif
        </div>
    </form>

    @if ($isEdit)
        <form id="delete-match-form" method="POST" action="{{ route('admin.matches.destroy', $match) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
        <form id="adopt-motm-form" method="POST" action="{{ route('admin.matches.motm.adopt', $match) }}" class="hidden">
            @csrf
        </form>
        <form id="reset-motm-form" method="POST" action="{{ route('admin.matches.motm.reset', $match) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection