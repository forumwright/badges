@props(['badge', 'level' => 0, 'size' => 84, 'small' => false, 'off' => false, 'alt' => ''])
{{-- look: whoever uses it says what it shows, in alt; empty where words stand beside it --}}
<img {{ $attributes->class('badges-medal') }} src="{{ \Forumwright\Badges\Files::url($badge, (int) $level, $small, $off) }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt }}" loading="lazy" decoding="async">
