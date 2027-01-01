{{-- Somebody's badges, and the words the newest given ones came with. $held: Shelf::of(). --}}
<ul class="badges-shelf">
    @foreach ($held as $h)
        <li><a href="{{ $h->badge->url() }}"><x-badges::medal :badge="$h->badge" :level="$h->level" :number="$h->shown()" size="84" /><b>{{ $h->badge->name }}</b><small>{{ $h->shown() !== null ? __('badges::messages.number', ['number' => $h->shown()]) : ($h->bought ? '' : ($h->badge->ofCourse() ? $h->badge->course?->title() : ($h->badge->levels ? __('badges::messages.level_'.\Forumwright\Badges\Badge::LEVELS[max(1, $h->level)]) : ($h->given_by !== null || $h->badge->rule === null ? __('badges::messages.given_on') : '')))) }}</small></a></li>
    @endforeach
</ul>
@foreach ($held->whereNotNull('words')->sortByDesc('since')->take($words ?? 20)->load('giver:id,display_name,anonymized_at') as $h)
    <div class="badges-said" style="--b: {{ $h->badge->color }}"><x-badges::medal :badge="$h->badge" :level="$h->level" :number="$h->shown()" size="46" /><p>“{{ $h->words }}” <span class="badges-muted">{{ $h->badge->name }}, {{ $h->giver && ! $h->giver->anonymized_at ? __('badges::messages.from', ['name' => $h->giver->display_name]) : __('badges::messages.from_team') }}</span></p></div>
@endforeach
