{{-- The Badge tab in a course's editor. The same words stand on our own page there, as the tab that's open. --}}
@if (app(\Forumwright\Badges\CourseBadges::class)->may(auth()->user(), $course))
@if (request()->routeIs('badges.course'))<span aria-current="page">{{ __('badges::messages.course.tab') }}</span>
@else<a href="{{ route('badges.course', $course->slug) }}" class="shrink-0 px-[18px] py-3 text-sm font-semibold text-white/80 no-underline hover:text-white">{{ __('badges::messages.course.tab') }}</a>@endif
@endif
