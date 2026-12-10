@extends('layouts.app')

@section('title', __('messages.clubs.title') . ' — ' . __('messages.site_short'))
@section('meta_description', __('messages.clubs.subtitle'))
@section('og_type', 'website')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ __('messages.clubs.title') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('messages.clubs.subtitle') }}</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($clubs as $club)
            <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300">
                <div>
                    <div class="flex items-center gap-3.5">
                        <x-club-badge :club="$club" size="lg" />
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">
                                <a href="{{ route('clubs.show', ['slug' => $club->slug]) }}" class="hover:text-red-700">
                                    {{ $club->translate('name') }}
                                </a>
                            </h2>
                            <p class="text-xs text-slate-500">{{ $club->translate('city') }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3 text-xs">
                        <div>
                            <dt class="text-slate-400">{{ __('messages.clubs.stadium') }}</dt>
                            <dd class="font-medium text-slate-700 truncate">{{ $club->translate('stadium') }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">{{ __('messages.clubs.titles') }}</dt>
                            <dd class="font-bold text-slate-900">{{ $club->titles_count }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                    <x-admin-edit-link :href="route('admin.clubs.edit', $club)" />
                    <a href="{{ route('clubs.show', ['slug' => $club->slug]) }}" class="text-xs font-semibold text-red-700 hover:underline">
                        {{ __('messages.clubs.view_club') }}
                    </a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
