@extends('admin.layout')

@section('title', 'إعدادات الموسم — إدارة TunisieLeague')
@section('heading', 'إعدادات الموسم')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div>
            <label for="current_season" class="block text-xs font-semibold text-slate-700 mb-1">الموسم الرياضي الحالي *</label>
            <input
                id="current_season"
                type="text"
                name="current_season"
                value="{{ old('current_season', $currentSeason) }}"
                required
                dir="ltr"
                placeholder="2025-2026"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-start focus:border-red-600 focus:outline-none"
            >
            <p class="mt-1.5 text-xs text-slate-500">يظهر هذا الموسم في الهيدر وجدول الترتيب ويُستخدم افتراضياً عند إضافة مباريات أو هدافين جدد.</p>
        </div>

        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700">
            <input type="checkbox" name="sync_existing" value="1" class="mt-0.5 rounded border-slate-300 text-red-600">
            <span>
                <strong class="block text-slate-900">تطبيق الموسم الجديد على المباريات والهدافين الحاليين</strong>
                <span class="text-slate-500">اترك هذا الخيار غير محدد إذا كنت تريد بدء موسم جديد مع الاحتفاظ بأرشيف الموسم السابق.</span>
            </span>
        </label>

        <div class="pt-1">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                حفظ الإعدادات
            </button>
        </div>
    </form>
@endsection
