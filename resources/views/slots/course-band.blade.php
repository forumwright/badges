{{-- On a course's page, for whoever hasn't joined: what they'd get for finishing it. --}}
@php
    $shelf = app(\Forumwright\Badges\Shelf::class);
    $is = $shelf->open($viewer) ? app(\Forumwright\Badges\CourseBadges::class)->standing($course, $viewer) : null;
@endphp
@if ($is !== null)
@include('badges::slots.course-style')
@php $n = array_sum($shelf->counts()[$is['badge']->id] ?? []); @endphp
<a class="bgp-earn" href="{{ $is['badge']->url() }}"><x-badges::medal :badge="$is['badge']" size="184" loading="eager" /><p>{{ __('badges::messages.course.'.($is['state'] === 'got' ? 'got' : 'earn')) }}</p><b>{{ $is['badge']->name }}</b><small>{{ trans_choice('badges::messages.people_have', $n, ['count' => number_format($n)]) }}</small></a>
@endif
