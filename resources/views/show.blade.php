@extends('forumwright::layouts.app', ['title' => $badge->name, 'description' => trim(($badge->forCourse() === null ? '' : $badge->forCourse().'. ').$badge->lineFor(false))])

@php
    use Forumwright\Badges\Badge;
    $of = $next?->first();
@endphp

@section('content')
@include('badges::style')
<div class="badges">
    <a class="fwk-back" style="margin-block: -10px -14px" href="{{ route('badges.index') }}"><x-fw::icon name="chevron-left" size="16" />{{ __('badges::messages.all_badges') }}</a>
    <section class="badges-hero is-one" style="--b: {{ $badge->color }}">
        <div class="badges-say">
            <h1>{{ $badge->name }}</h1>
            <p>{{ $badge->lineFor($mine !== null) }}</p>
            @if ($from !== null)
                @php $tag = $from['url'] === null ? 'span' : 'a'; @endphp
                <{{ $tag }} class="badges-from"@if ($from['url'] !== null) href="{{ $from['url'] }}"@endif style="--c: {{ $from['color'] }}">@if ($from['cover'] !== null)<img src="{{ $from['cover'] }}" alt="">@else<i aria-hidden="true">{{ mb_strtoupper(mb_substr($from['title'], 0, 1)) }}</i>@endif<span><b>{{ $from['title'] }}</b><small>{{ $from['by'] === null ? __('badges::messages.course.from') : __('badges::messages.course.from_by', ['name' => $from['by']]) }}</small></span>@if ($from['url'] !== null)<x-fw::icon name="arrow-right" size="19" />@endif</{{ $tag }}>
            @elseif ($row !== null)
                <p class="badges-note"><x-fw::icon name="book" size="18" /><span>{{ __('badges::messages.course.from_gone') }}</span></p>
            @elseif ($badge->numbered)
                @if ($mine?->shown() !== null)<p class="badges-no"><b>{{ __('badges::messages.number', ['number' => $mine->shown()]) }}</b>{{ __('badges::messages.number_you', ['name' => $me->firstName()]) }}</p>
                @else<p class="badges-note"><x-fw::icon name="medal" size="18" /><span>{{ __('badges::messages.number_each') }}</span></p>@endif
            @elseif ($badge->rule === null)
                <p class="badges-note"><x-fw::icon name="heart" size="18" /><span>{{ __('badges::messages.by_team_why') }}</span></p>
            @elseif ($line !== null)
                <div class="badges-line" style="--p: {{ round($line[0], 1) }}%" aria-hidden="true"><i></i>
                    @foreach (array_values($badge->steps()) as $i => $step)<span @class(['is-got' => $has >= $step]) style="--at: {{ $line[1][$i] }}%"><u>@if ($has >= $step)<x-fw::icon name="check" size="13" />@endif</u>{{ number_format($step) }}</span>@endforeach
                </div>
                <p class="badges-note"><span><b>{{ app(\Forumwright\Badges\Shelf::class)->youHave($badge->rule, $has) }}</b>
                    @if ($of === null){{ __('badges::messages.you_have_all') }}
                    @elseif ($by_date !== null){{ __('badges::messages.on_day', ['day' => $by_date->copy()->addYears($of)->isoFormat('LL')]) }}{{ $badge->levels ? ': '.__('badges::messages.level_'.Badge::LEVELS[$next->keys()->first()]) : '' }}
                    @else{{ $badge->levels ? __('badges::messages.more_for', ['n' => number_format($of - $has), 'level' => __('badges::messages.level_'.Badge::LEVELS[$next->keys()->first()])]) : __('badges::messages.more_for_it', ['n' => number_format($of - $has)]) }}@endif</span></p>
            @else
                <p class="badges-note"><span>{{ $badge->levels ? implode(' · ', array_map(fn ($n) => number_format($n), $badge->steps())).' '.trans_choice('badges::messages.unit.'.$badge->rule->value, 2) : ($badge->rule->value === 'posts' && $badge->at1 === 1 ? __('badges::messages.first_post') : number_format((int) $badge->at1).' '.trans_choice('badges::messages.unit.'.$badge->rule->value, (int) $badge->at1)) }}</span></p>
            @endif
        </div>
        @if ($badge->levels)
            <ul class="badges-three">@foreach (Badge::LEVELS as $l => $name)<li><x-badges::medal :badge="$badge" :level="$l" :size="[1 => 112, 2 => 134, 3 => 158][$l]" /><b>{{ __('badges::messages.level_'.$name) }}</b><small>{{ trans_choice('badges::messages.people', $counts[$l] ?? 0, ['count' => number_format($counts[$l] ?? 0)]) }}</small></li>@endforeach</ul>
        @elseif ($mine?->shown() !== null)<div class="badges-big" aria-hidden="true"><x-badges::medal :badge="$badge" :number="$mine->shown()" size="240" /></div>
        @else<div class="badges-fan" aria-hidden="true"><x-badges::medal :badge="$badge" size="200" /></div>@endif
    </section>

    <section aria-labelledby="badges-people">
        <div class="badges-bar">
            <h2 class="badges-h2" id="badges-people">{{ trans_choice('badges::messages.people_have', $total, ['count' => number_format($total)]) }}</h2>
            @if ($gives && $row === null)<x-fw::button look="ghost" icon="medal" :href="route('badges.give', ['badge' => $badge->id])">{{ __('badges::messages.give_someone') }}</x-fw::button>@endif
            @if ($badge->levels && $total > 0)
                <nav class="badges-pills" aria-label="{{ __('badges::messages.give_level') }}">
                    <a href="{{ $badge->url() }}" @if ($level === null) aria-current="page" @endif>{{ __('badges::messages.show_all') }} <span>{{ number_format($total) }}</span></a>
                    @foreach (array_reverse(Badge::LEVELS, true) as $l => $name)<a href="{{ $badge->url() }}?level={{ $name }}" @if ($level === $l) aria-current="page" @endif>{{ \Illuminate\Support\Str::ucfirst(__('badges::messages.level_'.$name)) }} <span>{{ number_format($counts[$l] ?? 0) }}</span></a>@endforeach
                </nav>
            @endif
        </div>
        @php $menu = fn ($h) => array_values(array_filter([
            ['label' => __('badges::messages.see_profile'), 'icon' => 'user', 'href' => $h->user->profileUrl()],
            $me?->can('badges.manage') && $me->can('admin.access') ? ['label' => __('badges::messages.happened'), 'icon' => 'history', 'href' => \Forumwright\Badges\Admin\HistoryAdmin::getUrl(['who' => $h->user->handle], panel: 'admin')] : null,
            ['label' => __('badges::messages.take'), 'icon' => 'undo', 'tone' => 'danger', 'href' => $badge->url().'?take='.$h->user_id],
        ])); @endphp
        @if ($people->isNotEmpty() && $badge->numbered)
            <ul class="badges-wall" style="--b: {{ $badge->color }}">
                @foreach ($people as $h)
                    <li @class(['is-me' => $h->user_id === $me?->id])><x-badges::medal :badge="$badge" :number="$h->number" size="104" />
                        <span class="badges-person"><x-fw::avatar :member="$h->user" :size="26" alt="" /><a href="{{ $h->user->profileUrl() }}">@if ($h->number !== null)<span class="sr-only">{{ __('badges::messages.number', ['number' => $h->number]) }}, </span>@endif{{ $h->user->display_name }}</a></span>
                        @if ($gives)<x-fw::menu :label="__('badges::messages.more_for_row', ['name' => $h->user->display_name])" :items="$menu($h)" />@endif</li>
                @endforeach
            </ul>
        @elseif ($people->isNotEmpty() && $badge->rule === null && $row === null)
            <div class="badges-quotes">
                @foreach ($people as $h)
                    <article class="fw-card badges-quote" style="--b: {{ $badge->color }}">
                        @if ($h->words !== null)<blockquote>“{{ $h->words }}”</blockquote>@endif
                        <div class="badges-person"><x-fw::avatar :member="$h->user" :size="42" alt="" /><span class="badges-who"><a href="{{ $h->user->profileUrl() }}">{{ $h->user->display_name }}</a><span class="badges-muted badges-small">{{ $h->since->isToday() ? __('badges::messages.today') : $h->since->isoFormat('LL') }}</span></span>
                            @if ($gives)<x-fw::menu :label="__('badges::messages.more_for_row', ['name' => $h->user->display_name])" :items="$menu($h)" />@endif</div>
                    </article>
                @endforeach
            </div>
        @elseif ($people->isNotEmpty())
            <ul class="fw-card badges-rows">
                @foreach ($people as $h)
                    <li @class(['is-me' => $h->user_id === $me?->id])><x-fw::avatar :member="$h->user" :size="44" alt="" />
                        <span class="badges-who"><a href="{{ $h->user->profileUrl() }}">{{ $h->user->display_name }}@if ($h->user_id === $me?->id) <span class="badges-chip">{{ __('badges::messages.you') }}</span>@endif</a><span class="badges-muted badges-small">{{ $h->since->isToday() ? __('badges::messages.today') : $h->since->isoFormat($gives ? 'll' : 'LL') }}</span></span>
                        @if ($badge->levels)<span class="badges-has"><x-badges::medal :badge="$badge" :level="$h->level" size="40" /><span>{{ __('badges::messages.level_'.Badge::LEVELS[max(1, $h->level)]) }}</span></span>@endif
                        @if ($gives)<x-fw::menu :label="__('badges::messages.more_for_row', ['name' => $h->user->display_name])" :items="$menu($h)" />@endif</li>
                @endforeach
            </ul>
        @endif
        <x-fw::pages :of="$people" style="margin-block-start: 16px" />
    </section>

    @if ($takenFrom->isNotEmpty())
        <section aria-labelledby="badges-taken">
            <h2 class="badges-h2" id="badges-taken">{{ __('badges::messages.course.taken_from') }}</h2>
            <p class="badges-muted">{{ __('badges::messages.course.taken_from_help') }}</p>
            <ul class="fw-card badges-rows">
                @foreach ($takenFrom as $h)
                    <li><x-fw::avatar :member="$h->user" :size="44" alt="" />
                        <span class="badges-who"><a href="{{ $h->user->profileUrl() }}">{{ $h->user->display_name }}</a><span class="badges-muted badges-small">{{ __('badges::messages.course.taken_on', ['day' => $h->taken_at->isoFormat('LL')]) }}</span></span>
                        <form method="POST" action="{{ route('badges.back', $badge->id) }}">@csrf<input type="hidden" name="member" value="{{ $h->user_id }}"><x-fw::button type="submit" look="ghost" size="small" icon="undo">{{ __('badges::messages.course.give_back') }}</x-fw::button></form></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($take !== null)
        <x-fw::dialog id="badges-take" :title="__('badges::messages.take_title', ['badge' => $badge->name, 'name' => $take->user->display_name])">
            <form method="POST" action="{{ route('badges.take', $badge->id) }}" class="badges-form">
                @csrf
                <input type="hidden" name="member" value="{{ $take->user_id }}">
                <p class="badges-muted">{{ __($row === null ? 'badges::messages.take_help' : 'badges::messages.course.take_help') }}</p>
                <x-fw::field name="why" :label="__('badges::messages.take_why')"><x-fw::textarea rows="2" maxlength="280" /></x-fw::field>
                <div class="fwk-dialog-end"><x-fw::button look="quiet" data-fw-dismiss>{{ __('badges::messages.keep') }}</x-fw::button><x-fw::button look="danger" type="submit">{{ __('badges::messages.take') }}</x-fw::button></div>
            </form>
        </x-fw::dialog>
        <script type="module">window.fw?.open('badges-take');</script>
    @endif
</div>
@endsection
