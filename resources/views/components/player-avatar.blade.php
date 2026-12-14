@props([
    'photoUrl' => null,
    'name' => '',
    'class' => 'h-11 w-11 rounded-full',
    'iconClass' => 'h-6 w-6',
])

@if ($photoUrl)
    <img src="{{ $photoUrl }}" alt="{{ $name }}" {{ $attributes->merge(['class' => "{$class} shrink-0 object-cover object-top border border-slate-200"]) }}>
@else
    <span {{ $attributes->merge(['class' => "{$class} inline-flex shrink-0 items-center justify-center bg-slate-100 text-slate-400 border border-slate-200"]) }} aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor" class="{{ $iconClass }}">
            <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
        </svg>
    </span>
@endif
