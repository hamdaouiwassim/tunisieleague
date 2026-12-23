@props(['club' => null, 'label' => null, 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'w-7 h-7 text-[10px]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-14 h-14 text-sm',
        'xl' => 'w-20 h-20 text-lg',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $bg = $club?->primary_color ?? '#334155';
    $fg = $club?->secondary_color ?? '#FFFFFF';
    $text = $club?->short_name ?? ($label ? mb_strtoupper(mb_substr($label, 0, 3)) : 'TUN');
    $logoUrl = $club?->logoUrl();
@endphp

@if ($logoUrl)
    @php
        $padClass = in_array($size, ['lg', 'xl'], true) ? 'p-1' : 'p-0.5';
    @endphp
    <img
        src="{{ $logoUrl }}"
        alt="{{ $club->translate('name') }}"
        class="{{ $sizeClass }} {{ $padClass }} inline-block shrink-0 rounded-full bg-white object-contain shadow-xs ring-2 ring-slate-100"
    >
@else
    <span
        class="{{ $sizeClass }} inline-flex shrink-0 items-center justify-center rounded-full font-extrabold tracking-tight shadow-sm ring-2 ring-white"
        style="background-color: {{ $bg }}; color: {{ $fg }};"
        aria-hidden="true"
    >
        {{ $text }}
    </span>
@endif
