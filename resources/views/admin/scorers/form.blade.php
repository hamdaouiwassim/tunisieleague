@extends('admin.layout')

@php $isEdit = $scorer->exists; @endphp

@section('title', ($isEdit ? 'تعديل هداف' : 'إضافة هداف') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل بيانات الهداف' : 'إضافة هداف جديد')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.scorers.update', $scorer) : route('admin.scorers.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الموسم *</label>
                <input type="text" name="season" value="{{ old('season', $scorer->season ?? '2025-2026') }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">النادي *</label>
                <select name="club_id" id="scorer-club-select" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('club_id', $scorer->club_id) == $c->id)>{{ $c->translate('name', 'ar') }} ({{ $c->short_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اسم اللاعب *</label>
                @php
                    $selectedClubId = old('club_id', $scorer->club_id ?? $clubs->first()?->id);
                    $selectedPlayerName = old('player_name', $scorer->player_name);
                    $initialClubPlayers = $clubPlayersByClub[$selectedClubId] ?? [];
                @endphp
                <select name="player_name" id="scorer-player-select" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">— اختر اللاعب من قاعدة البيانات —</option>
                    @foreach ($initialClubPlayers as $p)
                        <option value="{{ $p['name'] }}" @selected($selectedPlayerName === $p['name'])>
                            {{ $p['number'] ? "#{$p['number']} " : '' }}{{ $p['name'] }}{{ $p['role'] ? " ({$p['role']})" : '' }}
                        </option>
                    @endforeach
                    @if ($selectedPlayerName && ! collect($initialClubPlayers)->contains('name', $selectedPlayerName))
                        <option value="{{ $selectedPlayerName }}" selected>{{ $selectedPlayerName }}</option>
                    @endif
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الأهداف *</label>
                <input type="number" name="goals" value="{{ old('goals', $scorer->goals ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">التمريرات الحاسمة *</label>
                <input type="number" name="assists" value="{{ old('assists', $scorer->assists ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ضربات الجزاء *</label>
                <input type="number" name="penalties" value="{{ old('penalties', $scorer->penalties ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">عدد المباريات *</label>
                <input type="number" name="matches_played" value="{{ old('matches_played', $scorer->matches_played ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <label for="scorer-photo-input" class="block text-xs font-semibold text-slate-700 mb-2">صورة اللاعب (اختياري، حد أقصى 4 ميغابايت)</label>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($scorer->photoUrl())
                    <img src="{{ $scorer->photoUrl() }}" alt="الصورة الحالية" class="h-16 w-16 rounded-full border border-slate-200 object-cover">
                @endif
                <div class="flex-1 space-y-2">
                    <input id="scorer-photo-input" type="file" name="photo" accept="image/*" class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    @if ($scorer->photoUrl())
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-red-700">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-red-600">
                            <span>حذف الصورة الحالية</span>
                        </label>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'تحديث البيانات' : 'حفظ الهداف' }}
            </button>
            <a href="{{ route('admin.scorers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>

    <script>
        (function () {
            const playersByClub = @json($clubPlayersByClub ?? []);
            const clubSelect = document.getElementById('scorer-club-select');
            const playerSelect = document.getElementById('scorer-player-select');
            if (!clubSelect || !playerSelect) return;

            const renderPlayers = (preserveName = '') => {
                const clubId = clubSelect.value;
                const players = playersByClub[clubId] || [];
                const current = preserveName || playerSelect.value;

                playerSelect.innerHTML = '<option value="">— اختر اللاعب من قاعدة البيانات —</option>';

                let found = false;
                players.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = p.name;
                    opt.textContent = `${p.number ? '#' + p.number + ' ' : ''}${p.name}${p.role ? ' (' + p.role + ')' : ''}`;
                    if (current && current === p.name) {
                        opt.selected = true;
                        found = true;
                    }
                    playerSelect.appendChild(opt);
                });

                if (current && !found && preserveName) {
                    const fallback = document.createElement('option');
                    fallback.value = current;
                    fallback.textContent = current;
                    fallback.selected = true;
                    playerSelect.appendChild(fallback);
                }
            };

            clubSelect.addEventListener('change', () => renderPlayers(''));
        })();
    </script>
@endsection
