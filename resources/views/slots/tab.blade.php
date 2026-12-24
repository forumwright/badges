@php
    $shelf = app(\Forumwright\Badges\Shelf::class);
    $n = $shelf->of($user)->count();
@endphp
@if ($n > 0 && $shelf->open(auth()->user()) && $shelf->shows($user, auth()->user()))<a href="{{ route('badges.of', $user->handle) }}" class="whitespace-nowrap px-3 py-3.5 text-fw-muted no-underline hover:text-fw-text">{{ __('badges::messages.tab') }} <span>{{ $n }}</span></a>@endif
