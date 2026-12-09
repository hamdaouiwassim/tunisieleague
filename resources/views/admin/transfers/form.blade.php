@extends('admin.layout')

@php $isEdit = $transfer->exists; @endphp

@section('title', ($isEdit ? 'تعديل انتقال' : 'إضافة انتقال') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل صفقة الانتقال' : 'إضافة انتقال جديد')

@section('content')
    <form method="POST" action="{{ $isEdit ? route('admin.transfers.update', $transfer) : route('admin.transfers.store') }}" class="max-w-5xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اسم اللاعب *</label>
                <input type="text" name="player_name[ar]" value="{{ old('player_name.ar', $transfer->player_name['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">قيمة الصفقة *</label>
                <input type="text" name="fee_display[ar]" value="{{ old('fee_display.ar', $transfer->fee_display['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="مثال: انتقال حر / 450 ألف يورو">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المركز *</label>
                <select name="position" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['GK', 'DF', 'MF', 'FW'] as $pos)
                        <option value="{{ $pos }}" @selected(old('position', $transfer->position) === $pos)>{{ __('messages.transfers.positions.' . $pos) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">نوع الصفقة *</label>
                <select name="transfer_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['permanent', 'loan', 'free'] as $t)
                        <option value="{{ $t }}" @selected(old('transfer_type', $transfer->transfer_type) === $t)>{{ __('messages.transfers.types.' . $t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الحالة *</label>
                <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['official', 'rumor'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $transfer->status) === $st)>{{ __('messages.transfers.status.' . $st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">تاريخ الإعلان *</label>
                <input type="datetime-local" name="announced_at" value="{{ old('announced_at', optional($transfer->announced_at)->format('Y-m-d\TH:i')) }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-3 rounded-xl bg-slate-50 p-4 border border-slate-200">
                <label class="block text-xs font-bold text-slate-700">من نادي (البطولة التونسية)</label>
                <select name="from_club_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">— نادي خارجي / لاعب حر —</option>
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('from_club_id', $transfer->from_club_id) == $c->id)>{{ $c->translate('name', 'ar') }}</option>
                    @endforeach
                </select>
                <input type="text" name="from_club_external[ar]" value="{{ old('from_club_external.ar', $transfer->from_club_external['ar'] ?? '') }}" placeholder="نادي خارجي / لاعب حر" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>

            <div class="space-y-3 rounded-xl bg-slate-50 p-4 border border-slate-200">
                <label class="block text-xs font-bold text-slate-700">إلى نادي (البطولة التونسية)</label>
                <select name="to_club_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">— نادي خارجي —</option>
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('to_club_id', $transfer->to_club_id) == $c->id)>{{ $c->translate('name', 'ar') }}</option>
                    @endforeach
                </select>
                <input type="text" name="to_club_external[ar]" value="{{ old('to_club_external.ar', $transfer->to_club_external['ar'] ?? '') }}" placeholder="نادي خارجي" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">ملخص الصفقة *</label>
            <textarea rows="3" name="summary[ar]" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('summary.ar', $transfer->summary['ar'] ?? '') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'تحديث الصفقة' : 'حفظ الصفقة' }}
            </button>
            <a href="{{ route('admin.transfers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>
@endsection
