@extends('admin.layout')

@php $isEdit = $club->exists; @endphp

@section('title', ($isEdit ? 'تعديل نادي' : 'إضافة نادي') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل نادي: ' . $club->translate('name', 'ar') : 'إضافة نادي جديد')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.clubs.update', $club) : route('admin.clubs.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الرمز المختصر *</label>
                <input type="text" name="short_name" value="{{ old('short_name', $club->short_name) }}" required maxlength="10" dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الرابط المختصر (تلقائي إذا ترك فارغاً)</label>
                <input type="text" name="slug" value="{{ old('slug', $club->slug) }}" dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">عدد ألقاب البطولة *</label>
                <input type="number" name="titles_count" value="{{ old('titles_count', $club->titles_count ?? 0) }}" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">سنة التأسيس</label>
                <input type="number" name="founded_year" value="{{ old('founded_year', $club->founded_year) }}" min="1850" max="2100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اللون الأساسي *</label>
                <input type="text" name="primary_color" value="{{ old('primary_color', $club->primary_color ?? '#C8102E') }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اللون الثانوي *</label>
                <input type="text" name="secondary_color" value="{{ old('secondary_color', $club->secondary_color ?? '#FFFFFF') }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
        </div>

        <hr class="border-slate-200">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اسم النادي *</label>
                <input type="text" name="name[ar]" value="{{ old('name.ar', $club->name['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المدينة *</label>
                <input type="text" name="city[ar]" value="{{ old('city.ar', $club->city['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الملعب *</label>
                <input type="text" name="stadium[ar]" value="{{ old('stadium.ar', $club->stadium['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700">
            <input type="checkbox" name="is_foreign" value="1" @checked(old('is_foreign', $club->is_foreign)) class="mt-0.5 rounded border-slate-300 text-red-600">
            <span>
                <strong class="block text-slate-900">نادي أجنبي (للمسابقات القارية / الخارجية فقط)</strong>
                <span class="text-slate-500">الأندية الأجنبية تظهر عند إضافة المباريات (مثل دوري أبطال أفريقيا وكأس الكونفدرالية) ولا تظهر في جدول ترتيب أو قائمة أندية الرابطة التونسية.</span>
            </span>
        </label>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <label for="club-logo-input" class="block text-xs font-semibold text-slate-700 mb-2">شعار النادي (اختياري، حد أقصى 4 ميغابايت)</label>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($club->logoUrl())
                    <img src="{{ $club->logoUrl() }}" alt="الشعار الحالي" class="h-16 w-16 rounded-full border border-slate-200 bg-white object-cover">
                @endif
                <div class="flex-1 space-y-2">
                    <input id="club-logo-input" type="file" name="logo" accept="image/*" class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    @if ($club->logoUrl())
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-red-700">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-red-600">
                            <span>حذف الشعار الحالي</span>
                        </label>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'تحديث النادي' : 'حفظ النادي' }}
            </button>
            <a href="{{ route('admin.clubs.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>

    @if ($isEdit)
        <section id="coach-changes" class="mt-6 max-w-4xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">تغييرات المدرب في الموسم</h2>
                <p class="mt-1 text-xs text-slate-500">توثيق استبدال المدرب بالتاريخ والموسم مع إمكانية تحديث المدرب الأول في الطاقم تلقائياً.</p>
            </div>

            <form method="POST" action="{{ route('admin.clubs.coach-changes.store', $club) }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="coach-season" class="block text-xs font-semibold text-slate-700 mb-1">الموسم *</label>
                        <input id="coach-season" type="text" name="season" value="{{ old('season', $currentSeason ?? \App\Models\SiteSetting::currentSeason()) }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-start">
                    </div>
                    <div>
                        <label for="coach-changed-at" class="block text-xs font-semibold text-slate-700 mb-1">تاريخ التغيير *</label>
                        <input id="coach-changed-at" type="date" name="changed_at" value="{{ old('changed_at', now()->format('Y-m-d')) }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="coach-outgoing" class="block text-xs font-semibold text-slate-700 mb-1">المدرب المغادر</label>
                        <input id="coach-outgoing" type="text" name="outgoing_coach_name" value="{{ old('outgoing_coach_name', $currentCoach?->name ?? '') }}" placeholder="اسم المدرب السابق" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="coach-incoming" class="block text-xs font-semibold text-slate-700 mb-1">المدرب الجديد *</label>
                        <input id="coach-incoming" type="text" name="incoming_coach_name" value="{{ old('incoming_coach_name') }}" required placeholder="اسم المدرب الجديد" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 sm:items-center">
                    <div>
                        <label for="coach-nationality" class="block text-xs font-semibold text-slate-700 mb-1">جنسية المدرب الجديد (اختياري)</label>
                        <input id="coach-nationality" type="text" name="incoming_coach_nationality" value="{{ old('incoming_coach_nationality') }}" placeholder="مثال: تونسي" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="coach-photo" class="block text-xs font-semibold text-slate-700 mb-1">صورة المدرب الجديد (اختياري)</label>
                        <input id="coach-photo" type="file" name="incoming_coach_photo" accept="image/*" class="block w-full text-xs text-slate-600 file:me-2 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    </div>
                    <div>
                        <label for="coach-reason" class="block text-xs font-semibold text-slate-700 mb-1">السبب / ملاحظة (اختياري)</label>
                        <input id="coach-reason" type="text" name="reason" value="{{ old('reason') }}" placeholder="مثال: إقالة، استقالة، فك ارتباط بالتراضي" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="update_staff" value="1" checked class="rounded border-slate-300 text-red-600">
                        <span>إنشاء ملف جديد للمدرب وتعيينه مدرباً أولاً في الطاقم</span>
                    </label>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                        + تسجيل تغيير المدرب
                    </button>
                </div>
            </form>

            @if ($club->coachChanges->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
                            <tr>
                                <th class="px-3 py-2 text-start">الموسم</th>
                                <th class="px-3 py-2 text-start">التاريخ</th>
                                <th class="px-3 py-2 text-start">المدرب المغادر</th>
                                <th class="px-3 py-2 text-start">المدرب الجديد</th>
                                <th class="px-3 py-2 text-start">السبب</th>
                                <th class="px-3 py-2 text-end">إجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($club->coachChanges as $change)
                                <tr>
                                    <td class="px-3 py-2 font-mono font-bold text-slate-700" dir="ltr">{{ $change->season }}</td>
                                    <td class="px-3 py-2 text-slate-600" dir="ltr">{{ $change->changed_at->format('Y-m-d') }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $change->outgoing_coach_name ?: '—' }}</td>
                                    <td class="px-3 py-2 font-bold text-slate-900">{{ $change->incoming_coach_name }}</td>
                                    <td class="px-3 py-2 text-slate-500">{{ $change->reason ?: '—' }}</td>
                                    <td class="px-3 py-2 text-end">
                                        <form method="POST" action="{{ route('admin.clubs.coach-changes.destroy', [$club, $change]) }}" onsubmit="return confirm('حذف هذا السجل؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded border border-red-200 px-2 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-xs text-slate-500">لا توجد تغييرات مدربين مسجلة لهذا النادي بعد.</p>
            @endif
        </section>
    @endif
@endsection
