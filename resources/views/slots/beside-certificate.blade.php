{{-- Beside the certificate somebody has just got: the course's badge, which came with it. Only its holder opens this page. --}}
@php
    $me = auth()->user();
    $row = $me === null || $courseId === null ? null : \Forumwright\Badges\CourseBadge::query()->where('course_id', $courseId)->whereNotNull('badge_id')->with('badge')->first();
    $held = $row === null ? null : \Forumwright\Badges\Held::query()->now()->where('badge_id', $row->badge_id)->where('user_id', $me->id)->first();
    $held === null || app(\Forumwright\Badges\Shelf::class)->saw($me, $held);
@endphp
@if ($held !== null)
<style>
.bgb { box-sizing: border-box; inline-size: 100%; max-inline-size: 460px; display: grid; grid-template-columns: 116px minmax(0, 1fr); gap: 14px; align-items: center; text-align: start; padding: 14px 16px 16px 12px; border: 1px solid var(--fw-line); border-radius: 22px; background: var(--fw-surface); color: var(--fw-text); overflow-wrap: anywhere; }
.bgb img { max-inline-size: none; inline-size: 116px; block-size: 116px; will-change: transform; filter: drop-shadow(0 20px 18px rgb(0 0 0 / .4)); } /* look: a shadow */
.bgb :is(small, b) { display: block; }
.bgb small { font-size: 14.5px; color: var(--fw-muted); }
.bgb b { font-size: 21px; font-weight: 800; line-height: 1.2; }
.bgb p { margin: 5px 0 12px; font-size: 14.5px; line-height: 1.45; color: var(--fw-muted); text-wrap: balance; }
.bgb .bgb-plain { min-block-size: 44px; padding-inline: 17px; font-size: 14.5px; border-color: var(--fw-line); color: var(--fw-text); }
.bgb .bgb-plain:hover { border-color: var(--fw-accent); color: var(--fw-accent); }
@media (min-width: 1200px) { /* there's room beside it: a certificate is 720 pixels wide */
  .bgb { position: absolute; inset-block-start: 66px; inset-inline-start: calc(50% + 360px); inline-size: calc(50% - 360px); max-inline-size: none; grid-template-columns: minmax(0, 1fr); justify-items: center; gap: 0; padding: 0 16px; border: 0; background: none; text-align: center; }
  .bgb img { inline-size: 196px; block-size: 196px; }
  .bgb small { margin-block-start: 12px; }
  .bgb b { font-size: 24px; }
}
</style>
<div class="bgb"><x-badges::medal :badge="$row->badge" size="196" loading="eager" /><div><small>{{ __('badges::messages.course.and_badge') }}</small><b>{{ $row->badge->name }}</b>@if ($row->badge->line !== '')<p>{{ $row->badge->line }}</p>@endif<x-fw::button look="ghost" class="bgb-plain" :href="$me->profileUrl()">{{ __('badges::messages.course.see_profile') }}</x-fw::button></div></div>
@endif
