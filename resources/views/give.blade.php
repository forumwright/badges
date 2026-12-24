@extends('forumwright::layouts.app', ['title' => __('badges::messages.give'), 'noindex' => true])

@section('content')
@include('badges::style')
@php $back = (string) request()->query('back', ''); $back = preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $back) ? $back : ''; @endphp
<div class="badges">
    <x-fw::page :title="__('badges::messages.give')" :back="$back !== '' ? url($back) : route('badges.index')" :back-label="$back !== '' ? null : __('badges::messages.all_badges')">
        <livewire:forumwright-badges-give :member="is_string(request('to')) ? request('to') : null" :badge="is_numeric(request('badge')) ? (int) request('badge') : null" :back="$back" />
    </x-fw::page>
</div>
@endsection
