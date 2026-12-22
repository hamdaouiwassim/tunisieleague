@extends('admin.layout')

@php $isEdit = $member->exists; @endphp

@section('title', ($isEdit ? 'تعديل عضو' : 'إضافة عضو') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل عضو / لاعب' : 'إضافة عضو / لاعب جديد')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.members.update', $member) : route('admin.members.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">النادي *</label>
                <select name="club_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('club_id', $member->club_id) == $c->id)>{{ $c->translate('name', 'ar') }} ({{ $c->short_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الفئة *</label>
                <select name="member_type" id="member-type-select" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="player" @selected(old('member_type', $member->member_type) === 'player')>لاعب</option>
                    <option value="staff" @selected(old('member_type', $member->member_type) === 'staff')>الطاقم الفني والإداري</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الاسم الكامل *</label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="member-role-select" class="block text-xs font-semibold text-slate-700 mb-1">الدور / المركز *</label>
                @php $selectedRole = old('role', $member->role); @endphp
                <select name="role" id="member-role-select" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— اختر الدور أو المركز —</option>
                    <optgroup label="الطاقم الفني والإداري" data-type="staff">
                        @foreach (\App\Models\ClubMember::STAFF_ROLES as $role)
                            <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $role }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="مراكز اللاعبين" data-type="player">
                        @foreach (\App\Models\ClubMember::PLAYER_ROLES as $role)
                            <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $role }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الاسم بالإنجليزية (اختياري)</label>
                <input type="text" name="name_en" value="{{ old('name_en', $member->name_en) }}" dir="ltr" placeholder="e.g. Youssef Msakni" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المركز بالإنجليزية (اختياري)</label>
                <input type="text" name="role_en" list="role-en-options" value="{{ old('role_en', $member->role_en) }}" dir="ltr" placeholder="e.g. Forward" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <datalist id="role-en-options">
                    @foreach (\App\Models\ClubMember::ENGLISH_POSITIONS as $posEn)
                        <option value="{{ $posEn }}">
                    @endforeach
                </datalist>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">رقم القميص (للاعبين)</label>
                <input type="number" name="squad_number" value="{{ old('squad_number', $member->squad_number) }}" min="1" max="99" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الجنسية</label>
                <input type="text" name="nationality" value="{{ old('nationality', $member->nationality) }}" placeholder="تونس" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">تاريخ الميلاد (العمر)</label>
                <input type="date" name="birth_date" value="{{ old('birth_date', $member->birth_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">القيمة التسويقية</label>
                <input type="text" name="market_value" value="{{ old('market_value', $member->market_value) }}" placeholder="500 ألف €" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الترتيب *</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $member->sort_order ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <label for="member-photo-input" class="block text-xs font-semibold text-slate-700 mb-2">الصورة الشخصية (اختياري، حد أقصى 4 ميغابايت)</label>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($member->photoUrl())
                    <img src="{{ $member->photoUrl() }}" alt="الصورة الحالية" class="h-16 w-16 rounded-full border border-slate-200 object-cover">
                @endif
                <div class="flex-1 space-y-2">
                    <input id="member-photo-input" type="file" name="photo" accept="image/*" class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    @if ($member->photoUrl())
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
                {{ $isEdit ? 'تحديث البيانات' : 'حفظ العضو' }}
            </button>
            <a href="{{ route('admin.members.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>

    <script>
        (function () {
            const typeSelect = document.getElementById('member-type-select');
            const roleSelect = document.getElementById('member-role-select');
            if (!typeSelect || !roleSelect) return;

            const syncRoleGroups = () => {
                const activeType = typeSelect.value;
                roleSelect.querySelectorAll('optgroup').forEach((group) => {
                    const matches = group.getAttribute('data-type') === activeType;
                    group.hidden = !matches;
                    group.disabled = !matches;
                });

                const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
                if (selectedOpt && selectedOpt.parentElement?.tagName === 'OPTGROUP' && selectedOpt.parentElement.disabled) {
                    roleSelect.value = '';
                }
            };

            typeSelect.addEventListener('change', syncRoleGroups);
            syncRoleGroups();
        })();
    </script>
@endsection
