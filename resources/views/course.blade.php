@extends('forumwright::layouts.app', ['title' => __('badges::messages.course.tab').' · '.$course->title, 'noindex' => true, 'wide' => true])

@php
    use Forumwright\Badges\{Drawing, Pages\MakeForCourse};
    $t = fn (string $key, array $with = []) => __('badges::messages.course.'.$key, $with);
    $here = route('badges.course', $course->slug);
    $said = session('badges.course');
    $data = fn (string $svg) => 'data:image/svg+xml;base64,'.base64_encode($svg);
@endphp

@section('content')
@include('badges::course-style')
<div class="bgc">
    <section class="bgc-top" style="--c: {{ $course->color }}">
        <div class="bgc-head">
            <div class="bgc-name"><p>{{ $t('builder') }}</p><h1>{{ $course->title }}</h1></div>
            @if ($runs)
                <span @class(['bgc-state', 'is-out' => $course->isPublished()])>{{ $course->isPublished() ? $t('published') : ($course->isClosed() ? $t('unpublished') : $t('draft')) }}</span>
                <a class="bgc-see" href="{{ $course->url() }}">{{ $t('preview') }}</a>
                @if ($course->isPublished())<button type="button" class="bgc-out" data-fw-open="bgc-unpublish">{{ $t('unpublish') }}</button>
                @else<form method="POST" action="{{ $here }}">@csrf<button type="submit" class="bgc-out" name="do" value="publish">{{ $t('publish') }}</button></form>@endif
            @endif
        </div>
        <nav class="bgc-tabs" aria-label="{{ $t('builder') }}">
            @if ($runs)
                <a href="{{ route('forumwright.courses.build', $course->slug) }}">{{ $t('outline') }}</a>
                <a href="{{ route('forumwright.courses.students', $course->slug) }}">{{ $t('students') }} <span>{{ number_format($course->students_count) }}</span></a>
                @if ($manages)<a href="{{ route('forumwright.courses.build', ['course' => $course->slug, 'tab' => 'details']) }}">{{ $t('details') }}</a>@endif
                <x-forumwright::slot name="course.builder.tabs" :course="$course" />
            @else<span aria-current="page">{{ $t('tab') }}</span>@endif
        </nav>
        <script>document.querySelector('.bgc-tabs [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });</script>
    </section>

    <div class="bgc-in">
        @if (is_string($said) && ! $making)<x-fw::notice tone="ok" role="status" :title="$said" />@endif
        @if ($making)
            <livewire:forumwright-badges-course :course="$course->id" :start="$start" />
        @elseif ($badge === null)
            @if ($row !== null)<x-fw::notice tone="danger" :title="$t('away')">{{ $row->said === null ? $t('away_none') : '“'.$row->said.'”' }}</x-fw::notice>@endif
            <section class="bgc-card bgc-empty">
                <div class="bgc-stage" style="--b: {{ $course->color }}"><img src="{{ $data(Drawing::none()) }}" width="236" height="236" alt=""></div>
                <div class="bgc-say"><h2>{{ $t('title') }}</h2><p>{{ $t('about') }}</p>
                    <div class="bgc-do"><x-fw::button icon="plus" :href="$here.'?make'">{{ $t('make') }}</x-fw::button></div>
                    @if ($finished > 0)<p class="bgc-fact"><x-fw::icon name="users" size="19" /><span><b>{{ trans_choice('badges::messages.course.finished_n', $finished, ['count' => number_format($finished)]) }}</b> {{ trans_choice('badges::messages.course.finished_too', $finished) }}</span></p>@endif</div>
            </section>
            <section><h2 class="bgc-h3">{{ $t('ideas') }}</h2><p class="bgc-mu">{{ $t('ideas_help') }}</p>
                <ul class="bgc-ideas">@foreach (MakeForCourse::IDEAS as $picture => $shape)<li><a href="{{ $here.'?make='.$picture }}" style="--b: {{ $course->color }}"><img src="{{ $data(Drawing::svg($shape, (string) $course->color, $picture, course: true)) }}" width="138" height="138" alt="{{ $t('pictures.'.$picture) }}">{{ $t('idea') }}</a></li>@endforeach</ul></section>
        @else
            <section class="bgc-card bgc-has">
                <div class="bgc-stage" style="--b: {{ $badge->color }}"><x-badges::medal :badge="$badge" :off="! $row->enabled" size="268" /></div>
                <div class="bgc-about">
                    <div class="bgc-title"><div><h2>{{ $badge->name }}</h2><p>{{ $badge->line }}</p></div>
                        <form method="POST" action="{{ $here }}">@csrf<span aria-hidden="true">{{ $t($row->enabled ? 'on' : 'off') }}</span><button type="submit" name="do" value="{{ $row->enabled ? 'off' : 'on' }}" class="bgc-sw" role="switch" aria-checked="{{ $row->enabled ? 'true' : 'false' }}" aria-label="{{ $t('turn') }}"></button></form></div>
                    <ul class="bgc-nums"><li class="is-up"><b>{{ number_format($numbers['have']) }}</b><small>{{ trans_choice('badges::messages.course.have', $numbers['have']) }}</small></li><li><b>{{ number_format($numbers['way']) }}</b><small>{{ $t('way') }}</small></li><li><b>{{ number_format($numbers['month']) }}</b><small>{{ $t('month') }}</small></li></ul>
                    <p class="bgc-last">@if ($last->isNotEmpty())<span class="bgc-faces" aria-hidden="true">@foreach ($last as $h)<x-fw::avatar :member="$h->user" :size="36" alt="" />@endforeach</span><span>{{ $t('last', ['name' => $last->first()->user->display_name, 'when' => $last->first()->since->diffForHumans()]) }}</span>
                        @else<span class="bgc-mu">{{ $t($row->enabled ? 'last_none' : 'last_none_off') }}</span>@endif</p>
                    <div class="bgc-do"><x-fw::button icon="edit" :href="$here.'?make'">{{ $t('change') }}</x-fw::button><x-fw::button look="ghost" class="bgc-plain" icon="medal" :href="$badge->url()">{{ $t('see') }}</x-fw::button><x-fw::button look="quiet" class="bgc-mu" data-fw-open="bgc-delete">{{ $t('delete') }}</x-fw::button></div>
                </div>
            </section>
            <section class="bgc-card bgc-facts">@foreach (['look' => 'sparkle', 'earned' => 'lock', 'book' => 'book'] as $fact => $icon)<p class="bgc-fact"><x-fw::icon :name="$icon" size="19" /><span><b>{{ $t('fact_'.$fact) }}</b> {{ $t('fact_'.$fact.'_help') }}</span></p>@endforeach</section>
            <x-fw::dialog id="bgc-delete" :title="$t('delete_title', ['badge' => $badge->name])">
                <p>{{ trans_choice('badges::messages.course.delete_text', $numbers['have'], ['count' => number_format($numbers['have'])]) }}</p>
                <x-slot:actions><x-fw::button look="quiet" data-fw-dismiss>{{ __('badges::messages.keep') }}</x-fw::button><form method="POST" action="{{ $here }}">@csrf<x-fw::button look="danger" type="submit" name="do" value="delete">{{ $t('delete_do') }}</x-fw::button></form></x-slot:actions>
            </x-fw::dialog>
        @endif
    </div>
    @if ($runs && $course->isPublished())
        <x-fw::dialog id="bgc-unpublish" :title="$t('unpublish_title')">
            <p>{{ trans_choice('badges::messages.course.unpublish_text', $course->students_count, ['count' => number_format($course->students_count)]) }}</p>
            <x-slot:actions><x-fw::button look="quiet" data-fw-dismiss>{{ $t('cancel') }}</x-fw::button><form method="POST" action="{{ $here }}">@csrf<x-fw::button type="submit" name="do" value="unpublish">{{ $t('unpublish') }}</x-fw::button></form></x-slot:actions>
        </x-fw::dialog>
    @endif
</div>
@endsection
