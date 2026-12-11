@props([
    'title',
    'matches',
    'emptyMessage',
    'badge' => null,
    'badgeUrl' => null,
    'accent' => 'slate',
])

@php
    $dotClass = match ($accent) {
        'red' => 'bg-red-600',
        'emerald' => 'bg-emerald-600',
        default => 'bg-slate-600',
    };
@endphp

<div class="mb-8 last:mb-0">
    <div class="mb-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <span class="inline-block h-2.5 w-2.5 rounded-full {{ $dotClass }}"></span>
            <h3 class="text-lg font-extrabold text-slate-900">{{ $title }}</h3>
            @if ($badge)
                @if ($badgeUrl)
                    <a href="{{ $badgeUrl }}" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 transition hover:bg-red-50 hover:text-red-700">
                        {{ $badge }}
                    </a>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                        {{ $badge }}
                    </span>
                @endif
            @endif
        </div>
        @if ($matches->isNotEmpty())
            <span class="text-xs font-medium text-slate-500">{{ $matches->count() }}</span>
        @endif
    </div>

    @if ($matches->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
            {{ $emptyMessage }}
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($matches as $match)
                <x-match-card :match="$match" />
            @endforeach
        </div>
    @endif
</div>
