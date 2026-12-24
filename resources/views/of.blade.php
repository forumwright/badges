@extends('forumwright::layouts.app', ['title' => __('badges::messages.of_title', ['name' => $member->display_name]), 'noindex' => true])

@section('content')
@include('badges::style')
<div class="badges">
    <x-fw::page :title="__('badges::messages.of_title', ['name' => $member->display_name])" :back="$member->profileUrl()" :back-label="$member->display_name">
        <x-slot:actions>
            @if ($self)
                <x-fw::button look="ghost" icon="eye" :href="route('badges.mine')">{{ __('badges::messages.choose') }}</x-fw::button>
            @endif
            <x-fw::button look="ghost" icon="medal" :href="route('badges.index')">{{ __('badges::messages.all_badges') }}</x-fw::button>
        </x-slot:actions>
        @if ($held->isEmpty())
            <x-fw::empty icon="medal" :title="__('badges::messages.of_none')" :text="__('badges::messages.of_none_help')" />
        @else
            <x-fw::card>@include('badges::shelf', ['held' => $held])</x-fw::card>
        @endif
    </x-fw::page>
</div>
@endsection
