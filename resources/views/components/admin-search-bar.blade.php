@props([
    'action',
    'value' => '',
    'placeholder' => 'بحث...',
    'clearUrl' => null,
    'standalone' => true,
])

@if ($standalone)
    <form method="GET" action="{{ $action }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs">
        {{ $slot }}
        <div class="relative min-w-[220px] flex-1">
            <input
                type="search"
                name="q"
                value="{{ $value }}"
                placeholder="{{ $placeholder }}"
                aria-label="{{ $placeholder }}"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 focus:border-red-600 focus:bg-white focus:outline-none"
            >
        </div>
        <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800">
            بحث
        </button>
        @if ($value !== '')
            <a href="{{ $clearUrl ?? $action }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                مسح
            </a>
        @endif
    </form>
@else
    <div class="relative min-w-[200px] flex-1">
        <input
            type="search"
            name="q"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            aria-label="{{ $placeholder }}"
            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 focus:border-red-600 focus:bg-white focus:outline-none"
        >
    </div>
    <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800">
        بحث
    </button>
    @if ($value !== '')
        <a href="{{ $clearUrl ?? $action }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            مسح
        </a>
    @endif
@endif
