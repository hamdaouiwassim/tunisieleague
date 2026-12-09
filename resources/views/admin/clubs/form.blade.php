@extends('admin.layout')

@php $isEdit = $club->exists; @endphp

@section('title', ($isEdit ? 'تعديل نادي' : 'إضافة نادي') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل نادي: ' . $club->translate('name', 'ar') : 'إضافة نادي جديد')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.clubs.update', $club) : route('admin.clubs.store') }}" class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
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

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'تحديث النادي' : 'حفظ النادي' }}
            </button>
            <a href="{{ route('admin.clubs.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>
@endsection
