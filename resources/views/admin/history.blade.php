@php
    use Forumwright\Badges\Admin\{BadgesAdmin, HistoryAdmin};
    use Forumwright\Badges\Files;
    $face = fn ($u) => $u?->avatar_path ? new \Illuminate\Support\HtmlString('<img src="'.e($u->avatarUrl()).'" alt="">') : ($u?->initials() ?? '?');
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    <x-forumwright::admin.hero :hero="$hero" />
    @include('badges::admin.places', ['here' => HistoryAdmin::class])
    @if ($any)
        <section class="bga-card" aria-label="What happened, and who did it">
            <div class="bga-head"><span>What happened, and who did it</span><input type="search" class="bga-find" wire:model.live.debounce.350ms="who" placeholder="Member or badge" aria-label="Member or badge"></div>
            @forelse ($lines as $l)
                <div class="bga-row" wire:key="h-{{ $l->id }}">
                    <img src="{{ Files::url($l->badge, (int) $l->level, off: in_array($l->what, ['taken', 'refunded'], true)) }}" width="46" height="46" alt="">
                    <div class="bga-say"><p><span class="bga-face">{{ $face($l->member) }}</span><b>{{ $l->member?->display_name }}</b> <span class="bga-mu bga-sm">{{ $l->badge->title((int) $l->level) }}</span></p>
                        <p @class(['bga-sm', 'is-bad' => $l->what === 'taken', 'bga-mu' => $l->what !== 'taken'])>@if ($l->what === 'earned')Earned{{ $l->badge->ofCourse() && $l->badge->course?->title() !== null ? ' for finishing '.$l->badge->course->title() : '' }}{{ $l->number !== null ? ': '.number_format($l->number).' '.trans_choice('badges::messages.unit.'.($l->badge->rule->value ?? 'posts'), (int) $l->number) : '' }}@elseif ($l->what === 'bought')Came with something they bought @elseif ($l->what === 'refunded')Gone with the purchase it came with @else{{ $l->what === 'given' ? ($l->badge->ofCourse() ? 'Given back by ' : 'Given by ') : 'Taken back by ' }}{{ $l->by }}@if ($l->why !== null): {{ $l->what === 'given' ? '“'.$l->why.'”' : $l->why }}@endif @endif</p></div>
                    <time class="bga-date bga-mu bga-sm" datetime="{{ $l->created_at }}">{{ \Illuminate\Support\Carbon::parse($l->created_at)->diffForHumans() }}</time>
                </div>
            @empty<p class="bga-pad bga-mu">{{ trim($who) === '' ? 'Nothing has happened yet.' : 'Nothing found for “'.$who.'”.' }}</p>@endforelse
        </section>
        <x-filament::pagination :paginator="$lines" />
    @else
        <section class="bga-card bga-pad bga-form"><p>There are no badges yet. Pick your first ones, and what people did before today can count too.</p><p><a class="bga-btn is-main" href="{{ BadgesAdmin::getUrl() }}">Pick badges</a></p></section>
    @endif
</div>
</x-filament-panels::page>
