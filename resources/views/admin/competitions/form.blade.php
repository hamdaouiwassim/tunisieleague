@extends('admin.layout')

@php
    $isEdit = $competition->exists;
@endphp

@section('title', ($isEdit ? 'تعديل المسابقة' : 'إضافة بطولة / مسابقة') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل: ' . $competition->name : 'إضافة بطولة / مسابقة جديدة')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.competitions.update', $competition) : route('admin.competitions.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">اسم البطولة / المسابقة *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $competition->name) }}" required placeholder="مثال: الرابطة المحترفة الأولى" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
            </div>

            <div>
                <label for="short_name" class="block text-xs font-semibold text-slate-700 mb-1">الاسم المختصر *</label>
                <input id="short_name" type="text" name="short_name" value="{{ old('short_name', $competition->short_name) }}" required placeholder="مثال: الرابطة 1" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="key" class="block text-xs font-semibold text-slate-700 mb-1">المفتاح البرمجي (Key) *</label>
                <input id="key" type="text" name="key" value="{{ old('key', $competition->key) }}" required dir="ltr" placeholder="ligue_2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-start focus:border-red-600 focus:outline-none">
                <p class="mt-1 text-[11px] text-slate-500">أحرف إنجليزية صغيرة وأرقام وشرطة سفلية فقط (مثال: <code>ligue_2</code>).</p>
            </div>

            <div>
                <label for="slug" class="block text-xs font-semibold text-slate-700 mb-1">الرابط المختصر (Slug) *</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $competition->slug) }}" required dir="ltr" placeholder="tunisian-ligue-2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-start focus:border-red-600 focus:outline-none">
                <p class="mt-1 text-[11px] text-slate-500">يُستخدم في رابط المسابقة: <code>/competitions/slug</code></p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="type" class="block text-xs font-semibold text-slate-700 mb-1">نوع المسابقة *</label>
                <select id="type" name="type" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                    @foreach (\App\Models\Competition::TYPES as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected(old('type', $competition->type ?? 'league') === $typeKey)>
                            {{ $typeLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort_order" class="block text-xs font-semibold text-slate-700 mb-1">ترتيب العرض</label>
                <input id="sort_order" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $competition->sort_order ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900">نظام المسابقة والإعدادات</h3>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="format" class="block text-xs font-semibold text-slate-700 mb-1">نظام المسابقة *</label>
                    <select id="format" name="format" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                        @foreach (\App\Models\Competition::FORMATS as $formatKey => $formatLabel)
                            <option value="{{ $formatKey }}" @selected(old('format', $competition->format ?? 'league') === $formatKey)>
                                {{ $formatLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="teams_count" class="block text-xs font-semibold text-slate-700 mb-1">عدد الفرق المشاركة</label>
                    <input id="teams_count" type="number" name="teams_count" min="2" max="256" value="{{ old('teams_count', $competition->teams_count) }}" placeholder="مثال: 16" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>

                <div>
                    <label for="rounds_count" class="block text-xs font-semibold text-slate-700 mb-1">عدد الجولات / الأدوار</label>
                    <input id="rounds_count" type="number" name="rounds_count" min="1" max="100" value="{{ old('rounds_count', $competition->rounds_count) }}" placeholder="مثال: 30" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>
            </div>

            <div id="groups-settings-row" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="groups_count" class="block text-xs font-semibold text-slate-700 mb-1">عدد المجموعات</label>
                    <input id="groups_count" type="number" name="groups_count" min="1" max="32" value="{{ old('groups_count', $competition->groups_count) }}" placeholder="مثال: 4" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>

                <div>
                    <label for="qualifiers_per_group" class="block text-xs font-semibold text-slate-700 mb-1">المتأهلون من كل مجموعة</label>
                    <input id="qualifiers_per_group" type="number" name="qualifiers_per_group" min="1" max="16" value="{{ old('qualifiers_per_group', $competition->qualifiers_per_group) }}" placeholder="مثال: 2" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>
            </div>

            <div id="points-settings-row" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="points_win" class="block text-xs font-semibold text-slate-700 mb-1">نقاط الفوز</label>
                    <input id="points_win" type="number" name="points_win" min="1" max="10" value="{{ old('points_win', $competition->points_win ?? 3) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>

                <div>
                    <label for="points_draw" class="block text-xs font-semibold text-slate-700 mb-1">نقاط التعادل</label>
                    <input id="points_draw" type="number" name="points_draw" min="0" max="5" value="{{ old('points_draw', $competition->points_draw ?? 1) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-red-600 focus:outline-none">
                </div>
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 text-xs text-slate-700">
                <input type="checkbox" name="home_and_away" value="1" @checked(old('home_and_away', $competition->exists ? $competition->home_and_away : true)) class="mt-0.5 rounded border-slate-300 text-red-600">
                <span>
                    <strong class="block text-slate-900">مباريات ذهاب وإياب</strong>
                    <span class="text-slate-500">فعّل هذا الخيار إذا كانت المباريات تُلعب بنظام الذهاب والإياب (أو ألغِ التحديد لمباراة واحدة فاصلة).</span>
                </span>
            </label>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const formatSelect = document.getElementById('format');
                const groupsRow = document.getElementById('groups-settings-row');
                const pointsRow = document.getElementById('points-settings-row');
                if (!formatSelect) return;

                const syncFormatFields = () => {
                    const val = formatSelect.value;
                    const usesGroups = val === 'groups' || val === 'groups_knockout';
                    const isKnockoutOnly = val === 'knockout';
                    groupsRow?.classList.toggle('hidden', !usesGroups);
                    pointsRow?.classList.toggle('hidden', isKnockoutOnly);
                };

                formatSelect.addEventListener('change', syncFormatFields);
                syncFormatFields();
            });
        </script>

        <div>
            <label for="logo" class="block text-xs font-semibold text-slate-700 mb-1">شعار المسابقة (اختياري)</label>
            <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
            @if ($isEdit && $competition->logoUrl())
                <div class="mt-3 flex items-center gap-3">
                    <img src="{{ $competition->logoUrl() }}" alt="{{ $competition->name }}" class="h-12 w-12 rounded-lg border border-slate-200 object-contain p-1">
                    <label class="inline-flex items-center gap-2 text-xs text-red-700">
                        <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-red-600">
                        <span>حذف الشعار الحالي</span>
                    </label>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-700">
                <input type="checkbox" name="affects_standings" value="1" @checked(old('affects_standings', $competition->affects_standings)) class="mt-0.5 rounded border-slate-300 text-red-600">
                <span>
                    <strong class="block text-slate-900">تؤثر على جدول الترتيب العام</strong>
                    <span class="text-slate-500">فعّل هذا الخيار للدوري الرئيسي فقط حتى لا تؤثر مباريات الكؤوس على الترتيب.</span>
                </span>
            </label>

            <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $competition->exists ? $competition->is_active : true)) class="mt-0.5 rounded border-slate-300 text-red-600">
                <span>
                    <strong class="block text-slate-900">مفعلة في الموقع والـ Sitemap</strong>
                    <span class="text-slate-500">تظهر في تبويبات صفحة النتائج والروابط العامة.</span>
                </span>
            </label>
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'حفظ التعديلات' : 'إضافة المسابقة' }}
            </button>
            <a href="{{ route('admin.competitions.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                إلغاء
            </a>
        </div>
    </form>
@endsection
