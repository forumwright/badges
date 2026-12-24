{{-- Badges on a profile, under its head. The tab above it has asked for them already. --}}
@php
    $shelf = app(\Forumwright\Badges\Shelf::class);
    $viewer = auth()->user();
    $held = $shelf->open($viewer) && $shelf->shows($user, $viewer) ? $shelf->of($user) : collect();
    $self = $viewer?->is($user) ?? false;
@endphp
@if ($held->isNotEmpty())
    @include('badges::shelf-style')
    <x-fw::card>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 4px 14px">
            <h2 class="fw-h3" style="margin: 0; font-size: 19px; font-weight: 700">{{ __('badges::messages.title') }} <span style="color: var(--fw-muted); font-weight: 500">{{ $held->count() }}</span></h2>
            @if ($self)<x-fw::button look="quiet" size="small" icon="eye" :href="route('badges.mine')">{{ __('badges::messages.choose') }}</x-fw::button>
            @else<x-fw::button look="quiet" size="small" :href="route('badges.of', $user->handle)">{{ __('badges::messages.see_all') }}</x-fw::button>@endif
        </div>
        @include('badges::shelf', ['held' => $held->take(12), 'words' => $self ? 0 : 1])
    </x-fw::card>
@endif
