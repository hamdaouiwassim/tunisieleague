@props(['href', 'variant' => 'light', 'label' => 'تعديل'])

@if (auth()->check() && auth()->user()->is_admin)
    <a
        href="{{ $href }}"
        class="{{ $variant === 'dark'
            ? 'inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-xs font-bold text-white hover:bg-white/25 transition'
            : 'inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-red-700 transition' }}"
    >
        <span>{{ $label }}</span>
    </a>
@endif
