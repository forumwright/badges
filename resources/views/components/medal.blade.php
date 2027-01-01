@props(['badge', 'level' => 0, 'size' => 84, 'small' => false, 'off' => false, 'alt' => '', 'number' => null])
{{-- Each one gets a layer of its own: without it, Chrome on Android puts pieces of the page around it in the wrong place --}}
{{-- look: whoever uses it says what it shows, in alt; empty where words stand beside it --}}
@php $plate = $small || $off ? null : \Forumwright\Badges\Drawing::plate($number, $badge->color); @endphp
@if ($plate === null)
<img {{ $attributes->class('badges-medal')->style('will-change: transform') }} src="{{ \Forumwright\Badges\Files::url($badge, (int) $level, $small, $off) }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt }}" loading="lazy" decoding="async">
@else
{{-- Somebody's number lies on it as a drawing of its own, so the file stays the same for everybody. Its rules come with it: a card or a mail has no others --}}
<span {{ $attributes->except('loading')->class('badges-medal badges-numbered')->style('position: relative; display: inline-block; flex: none; line-height: 0; will-change: transform') }}><img src="{{ \Forumwright\Badges\Files::url($badge, (int) $level) }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt }}" loading="lazy" decoding="async" style="margin: 0; transform: none; animation: none">{{ new \Illuminate\Support\HtmlString(str_replace('<svg ', '<svg style="position: absolute; inset: 0; inline-size: 100%; block-size: 100%" ', $plate)) }}</span>
@endif
