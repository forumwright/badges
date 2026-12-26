{{-- Below the ring on a course's page, for its students and whoever runs it: the badge, filled as far as they are. --}}
@php
    $me = auth()->user();
    $shelf = app(\Forumwright\Badges\Shelf::class);
    $is = $shelf->open($me) ? app(\Forumwright\Badges\CourseBadges::class)->standing($course, $me) : null;
    $n = $is !== null && $is['state'] === 'earn' ? array_sum($shelf->counts()[$is['badge']->id] ?? []) : 0;
@endphp
@if ($is !== null)
@include('badges::slots.course-style')
<a class="bgp-way" href="{{ $is['badge']->url() }}">@if (in_array($is['state'], ['way', 'soon'], true))<span class="bgp-fill" style="--p: {{ $is['percent'] }}"><x-badges::medal :badge="$is['badge']" size="116" off loading="eager" /><x-badges::medal :badge="$is['badge']" size="116" loading="eager" /></span>@else<x-badges::medal :badge="$is['badge']" size="116" loading="eager" />@endif
    <b>{{ $is['badge']->name }}</b><small>{{ match ($is['state']) { 'way' => trans_choice('badges::messages.course.left', $is['left'], ['count' => number_format($is['left'])]), 'earn' => trans_choice('badges::messages.people_have', $n, ['count' => number_format($n)]), default => __('badges::messages.course.'.$is['state']) } }}</small></a>
@endif
