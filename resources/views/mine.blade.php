@extends('forumwright::layouts.app', ['title' => __('badges::messages.choose'), 'noindex' => true])

@php $shown = $held->whereNotNull('place')->sortBy('place')->take($beside); @endphp

@section('content')
@include('badges::style')
<div class="badges">
    <x-fw::page :title="__('badges::messages.choose')" :text="__('badges::messages.'.($beside > 0 ? 'choose_help' : 'choose_help_shown'))" :back="route('badges.of', $me->handle)" :back-label="__('badges::messages.of_title', ['name' => $me->display_name])">
        @if ($held->isEmpty())
            <x-fw::empty icon="medal" :title="__('badges::messages.of_none')" :text="__('badges::messages.of_none_help')"><x-fw::button :href="route('badges.index')">{{ __('badges::messages.all_badges') }}</x-fw::button></x-fw::empty>
        @else
            @if ($beside > 0)
            <x-fw::card>
                <p class="badges-muted badges-small">{{ __('badges::messages.choose_look') }}</p>
                <div class="badges-look"><x-fw::avatar :member="$me" :size="42" alt="" /><div><span class="badges-by"><b>{{ $me->display_name }}</b>@foreach ($shown as $h)<x-badges::medal :badge="$h->badge" :level="$h->level" size="20" small :alt="$h->badge->title($h->level)" />@endforeach <span class="badges-muted badges-small">{{ __('badges::messages.choose_when') }}</span></span><br>{{ __('badges::messages.choose_words') }}</div></div>
            </x-fw::card>
            @endif
            <ul class="fw-card badges-rows" style="margin-block-start: 0">
                @foreach ($held as $h)
                    @php $is = $h->place !== null && $h->place <= $beside; @endphp
                    <li id="badge-{{ $h->badge_id }}" @class(['is-pick', 'is-hidden' => $h->hidden])><x-badges::medal :badge="$h->badge" :level="$h->level" size="54" />
                        <span class="badges-who"><b>{{ $h->badge->title($h->level) }}</b>@if ($h->badge->ofCourse() && $h->badge->forCourse() !== null)<span class="badges-small">{{ $h->badge->forCourse() }}</span>@endif<span class="badges-muted badges-small">{{ $h->hidden ? __('badges::messages.hidden') : ($h->place !== null && ! $is && $beside > 0 ? __('badges::messages.kept') : ($h->since->isToday() ? __('badges::messages.today') : $h->since->isoFormat('LL'))) }}</span></span>
                        <span class="badges-do">
                            @if ($beside > 0 && ! $h->badge->ofCourse())<form method="POST" action="{{ route('badges.choose') }}">@csrf<input type="hidden" name="badge" value="{{ $h->badge_id }}"><x-fw::button type="submit" size="small" name="do" :value="$is ? 'off' : 'beside'" :look="$is ? 'primary' : 'ghost'" :icon="$is ? 'check' : null" :aria-pressed="$is ? 'true' : 'false'" :disabled="$h->hidden">{{ $is ? __('badges::messages.beside') : __('badges::messages.put_beside') }}</x-fw::button></form>@endif
                            <form method="POST" action="{{ route('badges.choose') }}">@csrf<input type="hidden" name="badge" value="{{ $h->badge_id }}"><x-fw::button type="submit" look="quiet" name="do" :value="$h->hidden ? 'show' : 'hide'" :icon="$h->hidden ? 'eye-off' : 'eye'" :label="__('badges::messages.'.($h->hidden ? 'unhide' : 'hide'), ['badge' => $h->badge->name])" /></form>
                        </span></li>
                @endforeach
            </ul>
            <p class="badges-muted badges-small">{{ $beside > 0 ? trans_choice('badges::messages.fits', $beside, ['count' => $beside]) : '' }} {{ __('badges::messages.hiding') }}</p>
        @endif
    </x-fw::page>
</div>
@endsection
