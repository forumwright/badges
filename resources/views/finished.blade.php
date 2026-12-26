@extends('forumwright::layouts.app', ['title' => __('badges::messages.course.did_it', ['name' => $me->firstName()]), 'noindex' => true, 'wide' => true])

@php
    $t = fn (string $key, array $with = []) => __('badges::messages.course.'.$key, $with);
    $names = $last->map(fn ($h) => $h->user->firstName())->values();
    // Where the confetti lies: across, down, turned, which color. Around the badge and the words, not on them.
    $confetti = [[256, 0, 16, 0], [228, 24, 77, 1], [268, 59, 28, 2], [-282, 49, 67, 1], [-272, 31, 1, 2], [-335, 9, 62, 3], [-446, -13, 38, 4], [-355, -36, 3, 0], [-341, -29, 13, 1], [-389, -69, 66, 2], [-274, -80, 3, 3], [-372, -70, 75, 4], [-373, -87, 49, 0], [-268, -88, 51, 1], [-308, -151, 27, 3],
        [-141, -100, 4, 4], [-159, -110, 21, 0], [-69, -124, 59, 1], [3, -134, 39, 1], [124, -102, 63, 0], [184, -98, 78, 2], [194, -81, 62, 3], [327, -99, 17, 4], [351, -123, 84, 0], [345, -61, 9, 1], [225, -58, 44, 2], [248, -36, 44, 3], [291, -29, 5, 4], [416, 16, 26, 0], [265, 17, 52, 1]];
    $colors = ['#ffd84d', '#ff6f91', '#57c5f7', '#9be36c', '#fff']; // look: confetti
@endphp

@section('content')
<style>
.bgf { position: relative; margin: -24px -16px 0; padding-block-end: 48px; overflow: clip; text-align: center; overflow-wrap: anywhere; }
.bgf :is(h1, h2, p) { margin: 0; }
.bgf-band { min-block-size: 356px; padding: 46px 18px 206px; color: #fff; background: radial-gradient(560px 380px at 50% 104%, color-mix(in srgb, var(--b) 92%, #fff 8%), transparent 74%), linear-gradient(180deg, #0f1a33, color-mix(in srgb, var(--b) 24%, #0b1226)); } /* look: the badge’s own color, dark in every theme */
.bgf-band h1 { font-size: 43px; font-weight: 800; line-height: 1.15; letter-spacing: -.01em; }
.bgf-band p { margin: 10px auto 0; font-size: 18px; line-height: 1.5; color: #e4eafa; max-inline-size: 60ch; text-wrap: balance; } /* look: on the dark band */
.bgf-big { position: relative; display: grid; justify-items: center; margin-block-start: -196px; }
.bgf-big img { position: relative; max-inline-size: none; will-change: transform; filter: drop-shadow(0 26px 24px rgb(0 0 0 / .42)); } /* look: a shadow */
.bgf-big i { position: absolute; inset-block-start: calc(130px + var(--y) * 1px); inset-inline-start: calc(50% + var(--x) * 1px); inline-size: 11px; block-size: 11px; border-radius: 2.5px; background: var(--h); rotate: var(--r); }
.bgf-after { display: grid; justify-items: center; gap: 6px; padding: 16px 18px 0; }
.bgf-after h2 { font-size: 31px; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; }
.bgf-after > p { color: var(--fw-muted); font-size: 17px; line-height: 1.5; }
.bgf-after .bgf-last { display: flex; align-items: center; gap: 12px; margin-block: 16px 4px; color: var(--fw-text); }
.bgf-faces { flex: none; display: flex; }
.bgf-faces > * { border-radius: 50%; box-shadow: 0 0 0 2.5px var(--fw-bg); }
.bgf-faces > * + * { margin-inline-start: -9px; }
.bgf-do { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-block-start: 16px; }
.bgf-do > * { min-block-size: 50px; padding-inline: 24px; }
.bgf-do .bgf-plain { border-color: var(--fw-line); color: var(--fw-text); }
.bgf-do .bgf-plain:hover { border-color: var(--fw-accent); color: var(--fw-accent); }
@media (prefers-reduced-motion: no-preference) {
  .bgf-big img { animation: bgf-in .7s cubic-bezier(.2, 1.3, .3, 1) both; }
  .bgf-big i { animation: bgf-fly .8s .15s cubic-bezier(.15, .8, .3, 1) both; }
}
@keyframes bgf-in { from { transform: scale(.55); opacity: 0; } }
@keyframes bgf-fly { from { inset-block-start: 130px; inset-inline-start: 50%; opacity: 0; } }
@media (max-width: 760px) {
  .bgf-band { min-block-size: 338px; padding: 34px 18px 178px; }
  .bgf-band h1 { font-size: 34px; }
  .bgf-band p { font-size: 16.5px; }
  .bgf-big { margin-block-start: -168px; }
  .bgf-big img { inline-size: 232px; block-size: 232px; }
  .bgf-big i { inset-block-start: calc(112px + var(--y) * .72px); inset-inline-start: calc(50% + var(--x) * .72px); }
  .bgf-after h2 { font-size: 27px; }
  .bgf-after > p { font-size: 16px; }
  .bgf-after .bgf-last { text-align: start; }
  .bgf-do, .bgf-do > * { inline-size: 100%; }
}
</style>
<div class="bgf" style="--b: {{ $badge->color }}">
    <div class="bgf-band"><h1>{{ $t('did_it', ['name' => $me->firstName()]) }}</h1><p>{{ $t('did_all', ['course' => $course->title]) }}</p></div>
    <div class="bgf-big">@foreach ($confetti as [$x, $y, $r, $c])<i aria-hidden="true" style="--x: {{ $x }}; --y: {{ $y }}; --r: {{ $r }}deg; --h: {{ $colors[$c] }}"></i>@endforeach<x-badges::medal :badge="$badge" size="300" loading="eager" /></div>
    <div class="bgf-after">
        <h2>{{ $badge->name }}</h2>
        @if ($badge->line !== '')<p>{{ $badge->line }}</p>@endif
        <p class="bgf-last">@if ($too > 0)<span class="bgf-faces" aria-hidden="true">@foreach ($last as $h)<x-fw::avatar :member="$h->user" :size="36" alt="" />@endforeach</span><span>{{ trans_choice('badges::messages.course.too', $too, ['a' => $names[0], 'b' => $names[1] ?? '', 'c' => $names[2] ?? '', 'more' => number_format($too - 3)]) }}</span>
            @else<span>{{ $t('too_none') }}</span>@endif</p>
        <div class="bgf-do"><x-fw::button :href="$me->profileUrl()">{{ $t('see_profile') }}</x-fw::button><x-fw::button look="ghost" class="bgf-plain" :href="$course->url()">{{ $t('back') }}</x-fw::button></div>
    </div>
</div>
@endsection
