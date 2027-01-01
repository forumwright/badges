@extends('forumwright::layouts.app', ['title' => __('badges::messages.title'), 'description' => __('badges::messages.about')])

@php
    use Forumwright\Badges\Badge;
    $n = $held->count();
    $newest = $held->max('since');
    // Five in the band: a member's own, the best in the middle; for everyone else a few of what there is.
    $fan = $n > 0
        ? $held->sortByDesc(fn ($h) => [$h->place !== null, $h->level, $h->since])->take(5)->map(fn ($h) => [$h->badge, $h->level])->values()
        : collect([4, 8, 2, 10, 3])->map(fn ($i) => $badges->values()->get($i))->filter()->values()->map(fn ($b, $i) => [$b, [2, 0, 3, 0, 2][$i]]);
    $fan = collect([3, 1, 0, 2, 4])->filter(fn ($i) => isset($fan[$i]))->map(fn ($i) => $n > 0 ? $fan[$i] : $fan->values()[array_search($i, [3, 1, 0, 2, 4], true)] ?? null)->filter()->values();
    $first = $me !== null && $n === 0 && $ofCourses->isEmpty() ? ($badges->first(fn ($b) => $b->rule === \Forumwright\Badges\Rule::Posts) ?? $badges->first()) : null; // the one that's a post away
    $sizes = [1 => [170], 2 => [124, 124], 3 => [124, 158, 124], 4 => [104, 124, 124, 104], 5 => [104, 124, 158, 124, 104]];
@endphp

@section('content')
@include('badges::style')
<div class="badges">
    <section class="badges-hero">
        <div class="badges-say">
            <h1>{{ $first ? __('badges::messages.new_title') : __('badges::messages.title') }}</h1>
            <p>{{ $me === null ? __('badges::messages.about_guest') : ($first ? __('badges::messages.new_about') : __('badges::messages.about')) }}</p>
            @if ($n > 0)
                <div class="badges-me"><span class="badges-ring" style="--p: {{ round($n / max(1, $all) * 100) }}" aria-hidden="true">{{ $n }}</span><div><b>{{ __('badges::messages.n_of', ['n' => $n, 'all' => $all]) }}</b><small>{{ $newest->isToday() ? __('badges::messages.latest_today') : __('badges::messages.latest_on', ['day' => $newest->isoFormat('LL')]) }}</small></div></div>
            @elseif ($me === null)
                <a class="badges-white" href="{{ route('register') }}">{{ __('badges::messages.join') }}</a>
            @else
                <a class="badges-white" href="{{ route('forumwright.discussions') }}">{{ __('badges::messages.write') }}</a>
            @endif
        </div>
        @if ($first)<div class="badges-fan" aria-hidden="true"><x-badges::medal :badge="$first" size="210" /></div>
        @elseif ($fan->isNotEmpty())<div class="badges-fan" aria-hidden="true">@foreach ($fan as $i => [$b, $l])<x-badges::medal :badge="$b" :level="$l" :size="$sizes[$fan->count()][$i]" />@endforeach</div>@endif
    </section>

    @if ($counting)
        <x-fw::notice icon="clock" :title="__('badges::messages.counting')">{{ __('badges::messages.counting_help') }}</x-fw::notice>
    @elseif ($near !== [])
        <section aria-labelledby="badges-near">
            <h2 class="badges-h2" id="badges-near">{{ __('badges::messages.near') }}</h2>
            <p class="badges-muted badges-small badges-lock"><x-fw::icon name="lock" size="15" />{{ __('badges::messages.only_you') }}</p>
            <div class="badges-near">
                @foreach ($near as $x)
                    <a class="fw-card" href="{{ $x['badge']->url() }}" style="--b: {{ $x['badge']->color }}">
                        <span class="badges-round" style="--p: {{ round($x['part'] * 100) }}"><x-badges::medal :badge="$x['badge']" :level="$x['level']" size="70" /></span>
                        <span><b>{{ $x['badge']->title($x['level']) }}</b>
                            <span class="badges-muted badges-small">{{ $x['on'] === null ? __('badges::messages.has_of', ['has' => number_format($x['has']), 'of' => number_format($x['of']), 'unit' => trans_choice('badges::messages.unit.'.$x['badge']->rule->value, $x['of'])]) : number_format($x['of']).' '.trans_choice('badges::messages.unit.years', $x['of']) }}</span>
                            <span class="badges-left">{{ $x['on'] === null ? trans_choice('badges::messages.to_go', $x['of'] - $x['has'], ['count' => number_format($x['of'] - $x['has'])]) : __('badges::messages.on_day', ['day' => $x['on']->isoFormat('LL')]) }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($all > 0 || $fromCourses->isEmpty())
    <section aria-labelledby="badges-all">
        <div class="badges-bar">
            <h2 class="badges-h2" id="badges-all">{{ $n > 0 ? __('badges::messages.all_badges') : __('badges::messages.to_earn') }}</h2>
            @if ($n > 0)
                <nav class="badges-pills" aria-label="{{ __('badges::messages.show') }}">
                    @foreach (['all' => $all, 'mine' => $n, 'not' => $all - $n] as $k => $count)
                        <a href="{{ route('badges.index', $k === 'all' ? [] : ['show' => $k]) }}" @if ($show === $k) aria-current="page" @endif>{{ __('badges::messages.show_'.$k) }} <span>{{ $count }}</span></a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if ($all === 0)
            <x-fw::empty icon="medal" :title="__('badges::messages.none')" :text="__('badges::messages.none_help')" />
        @endif
        <div class="badges-grid">
            @foreach ($badges as $b)
                {{-- Whoever has none sees them all in full color; from the first one on, what's missing is paler. --}}
                @php $mine = $held[$b->id] ?? null; $on = $n === 0 || $mine !== null; $level = $mine ? $mine->level : ($n === 0 ? 3 : 1); @endphp
                <a @class(['fw-card badges-card', 'is-not' => ! $on]) href="{{ $b->url() }}" style="--b: {{ $b->color }}">
                    <span class="badges-top"><x-badges::medal :badge="$b" :level="$level" size="116" :off="! $on" />@if ($mine)<span class="badges-tick" title="{{ __('badges::messages.yours') }}"><x-fw::icon name="check" size="15" :label="__('badges::messages.yours')" /></span>@endif</span>
                    <b>{{ $b->name }}</b>
                    <p>{{ $b->lineFor($mine !== null) }}</p>
                    <span class="badges-how">
                        @if ($b->numbered){{ __('badges::messages.number_each') }}
                        @elseif ($b->rule === null){{ __('badges::messages.by_team') }}
                        @elseif ($b->levels)
                            <span class="badges-steps">@foreach ($b->steps() as $l => $of)@php $got = $n === 0 || ($mine && $mine->level >= $l); @endphp<span @class(['is-got' => $got])><x-badges::medal :badge="$b" :level="$l" size="24" small :off="! $got" :alt="__('badges::messages.level_'.Badge::LEVELS[$l])" />{{ number_format($of) }}</span>@endforeach</span>
                            <span>{{ trans_choice('badges::messages.unit.'.$b->rule->value, 2) }}</span>
                        @else {{ $b->rule->value === 'posts' && $b->at1 === 1 ? __('badges::messages.first_post') : number_format((int) $b->at1).' '.trans_choice('badges::messages.unit.'.$b->rule->value, (int) $b->at1) }}@endif
                    </span>
                    <span class="badges-count">{{ trans_choice('badges::messages.people', array_sum($counts[$b->id] ?? []), ['count' => number_format(array_sum($counts[$b->id] ?? []))]) }}</span>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    @if ($fromCourses->isNotEmpty())
        <section aria-labelledby="badges-courses">
            <h2 class="badges-h2" id="badges-courses">{{ __('badges::messages.course.list') }}</h2>
            <p class="badges-muted">{{ __('badges::messages.course.list_help') }}</p>
            <div class="badges-grid">
                @foreach ($fromCourses as $b)
                    @php $mine = $ofCourses->has($b->id); $on = $mine || ($n === 0 && $ofCourses->isEmpty()); @endphp
                    <a @class(['fw-card badges-card', 'is-not' => ! $on]) href="{{ $b->url() }}" style="--b: {{ $b->color }}">
                        <span class="badges-top"><x-badges::medal :badge="$b" size="116" :off="! $on" />@if ($mine)<span class="badges-tick" title="{{ __('badges::messages.yours') }}"><x-fw::icon name="check" size="15" :label="__('badges::messages.yours')" /></span>@endif</span>
                        <b>{{ $b->name }}</b>
                        <p>{{ $b->line }}</p>
                        @if ($b->course->title() !== null)<span class="badges-how"><span class="badges-course"><x-fw::icon name="cap" size="16" />{{ $b->course->title() }}</span></span>@else<span class="badges-how"></span>@endif
                        <span class="badges-count">{{ trans_choice('badges::messages.people', array_sum($counts[$b->id] ?? []), ['count' => number_format(array_sum($counts[$b->id] ?? []))]) }}</span>
                    </a>
                @endforeach
            </div>
            <x-fw::pages :of="$fromCourses" style="margin-block-start: 16px" />
        </section>
    @endif
</div>
@endsection
