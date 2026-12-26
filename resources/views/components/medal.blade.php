@props(['badge', 'level' => 0, 'size' => 84, 'small' => false, 'off' => false, 'alt' => ''])
{{-- Each one gets a layer of its own: without it, Chrome on Android puts pieces of the page around it in the wrong place --}}
{{-- look: whoever uses it says what it shows, in alt; empty where words stand beside it --}}
<img {{ $attributes->class('badges-medal')->style('will-change: transform') }} src="{{ \Forumwright\Badges\Files::url($badge, (int) $level, $small, $off) }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt }}" loading="lazy" decoding="async">
