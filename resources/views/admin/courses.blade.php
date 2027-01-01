@php
    use Forumwright\Badges\Admin\CourseBadgesAdmin;
    use Forumwright\Badges\Files;
    use Forumwright\View\Icons;
    $face = fn ($u) => $u?->avatar_path ? new \Illuminate\Support\HtmlString('<img src="'.e($u->avatarUrl()).'" alt="">') : ($u?->initials() ?? '?');
    $raw = fn (string $svg) => new \Illuminate\Support\HtmlString($svg); // our own drawings, from art.php
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    <x-forumwright::admin.hero :hero="$hero" />
    @include('badges::admin.places', ['here' => CourseBadgesAdmin::class])
    <section class="bga-card"><h3 class="bga-head"><span>Who may make one</span></h3><div class="bga-pad bga-form">
        @if ($alone !== null)<p class="bga-note">{{ Icons::svg('info', 20) }}<span><b>{{ $alone }}</b> It’s called “Make a badge for their own courses” there.</span></p>@endif
        <div class="bga-roles">@foreach ($roles as $r)<span><i style="background: {{ $r->color }}"></i>{{ $r->name }}</span>@endforeach @if ($toRoles !== null)<a class="bga-btn" href="{{ $toRoles }}">{{ Icons::svg('users', 18) }}Choose roles</a>@endif</div>
        <p class="bga-mu bga-sm">Only for courses they run themselves, one badge for each course. Whoever may make and change all badges can do it for every course.</p>
        <div class="bga-set bga-sep"><span><b id="bga-own">Pictures of their own</b><small>Turned off, they pick from the {{ $pictures }} that come with Badges.</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $own ? 'true' : 'false' }}" aria-labelledby="bga-own" wire:click="pictures"><i></i></button></div></div></section>

    @if ($all > 0)
    <section class="bga-card bga-list" aria-label="All of them">
        <div class="bga-head"><span>All of them</span>@if ($all > $each)<input type="search" class="bga-find" wire:model.live.debounce.350ms="find" placeholder="Badge or course" aria-label="Badge or course">@endif</div>
        @forelse ($rows as $row)
            @php $b = $row->badge; $n = array_sum($counts[$b->id] ?? []); $there = CourseBadgesAdmin::there($row); $edit = $there ? route('badges.course', $row->of->slug).'?make' : $b->url(); $by = CourseBadgesAdmin::by($row); @endphp
            <div @class(['bga-row', 'is-off' => ! $row->enabled]) wire:key="c-{{ $row->id }}">
                <img src="{{ Files::url($b, off: ! $row->enabled) }}" width="64" height="64" alt="">
                <div class="bga-say"><p><a class="bga-b" href="{{ $edit }}">{{ $b->name }}</a></p>@if ($b->line !== '')<p class="bga-mu bga-sm">{{ $b->line }}</p>@endif<p class="bga-how">{{ Icons::svg('cap', 15) }} <span>{{ $row->title() === null ? 'A course that isn’t here anymore' : $row->title().($there ? '' : ' (deleted)') }}{{ $by === null ? '' : ', by '.$by }}</span></p></div>
                <span class="bga-n"><b>{{ number_format($n) }}</b> <small>{{ $n === 1 ? 'person' : 'people' }}</small></span>
                @if ($there)<button type="button" class="bga-sw" role="switch" aria-checked="{{ $row->enabled ? 'true' : 'false' }}" aria-label="{{ $b->name }}" wire:click="turn({{ $row->id }})"><i></i></button>@else<span class="bga-sw"></span>@endif
                <div class="bga-menu" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" class="bga-dots" aria-label="More about {{ $b->name }}" x-bind:aria-expanded="open" x-on:click="open = ! open">{{ Icons::svg('more', 20) }}</button>
                    <div x-show="open" x-cloak>
                        @if ($there)<a href="{{ $edit }}">{{ Icons::svg('edit', 18) }}Change it</a>@endif
                        <a href="{{ $b->url() }}">{{ Icons::svg('users', 18) }}Who has it</a>
                        @if ($there)<a href="{{ $row->of->url() }}">{{ Icons::svg('cap', 18) }}See the course</a>@endif
                        <button type="button" class="is-bad" wire:click="ask({{ $row->id }})" x-on:click="open = false">{{ Icons::svg('trash', 18) }}Take it away…</button>
                    </div>
                </div>
            </div>
        @empty<p class="bga-pad bga-mu">Nothing found for “{{ $find }}”.</p>@endforelse
    </section>
    @if ($rows->hasPages())<x-filament::pagination :paginator="$rows" />@endif
    @endif

    <section class="bga-card"><h3 class="bga-head"><span>How people tell them from yours</span></h3><div class="bga-four">
        <div><div class="bga-look is-low"><figure><img src="{{ $apart['yours'] }}" width="72" height="72" alt=""><figcaption>Yours</figcaption></figure><figure><img src="{{ $apart['theirs'] }}" width="80" height="80" alt=""><figcaption>A course’s</figcaption></figure></div><div><b>They always stand on a book</b><p>It’s part of the drawing. Whoever makes one can’t take it off.</p></div></div>
        <div><div class="bga-look" style="gap: 12px" aria-hidden="true"><i><svg viewBox="-104 -104 208 208" width="34" height="34"><path d="{{ $art['shapes']['shield'] }}" fill="currentColor"/></svg></i>@foreach (['crown', 'key'] as $k)<i><svg viewBox="-64 -64 128 128" width="42" height="42">{{ $raw($art['pictures'][$k]) }}</svg></i>@endforeach</div><div><b>Shield, crown and key are yours</b><p>Whoever makes a badge for a course doesn’t get to pick them.</p></div></div>
        <div><div class="bga-look" aria-hidden="true"><div class="bga-taken"><span>{{ $apart['name'] }}</span><em>That’s a role here. Pick another name.</em></div></div><div><b>Some names are taken</b><p>Your roles, your own badges and “Team” or “Staff” are turned down.</p></div></div>
        <div><div class="bga-look"><div class="bga-names"><p><span class="bga-face">{{ $face($apart['me']) }}</span>{{ $apart['me']->display_name }} <img src="{{ $apart['small'] }}" width="20" height="20" alt=""><small>yours</small></p>@if ($apart['holder'] !== null)<p><span class="bga-face">{{ $face($apart['holder']) }}</span>{{ $apart['holder']->display_name }} <small>has {{ $apart['badge'] }}</small></p>@endif</div></div><div><b>Never beside a name</b><p>They show on profiles, on the course’s page and on a page of their own.</p></div></div>
    </div></section>

    @if ($asked !== null)
        @php $b = $asked['row']->badge; $n = $asked['people']; @endphp
        <dialog class="bga-dialog" wire:key="away-{{ $asked['row']->id }}" wire:ignore.self x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.keep()" x-on:click.self="$wire.keep()" aria-labelledby="bga-away">
            <form wire:submit="takeAway">
                <header><img src="{{ Files::url($b) }}" width="84" height="84" alt=""><h2 id="bga-away">Take “{{ $b->name }}” away?</h2></header>
                <p>{{ $n === 0 ? 'Nobody has it yet, and' : ($n === 1 ? 'One person has it. It leaves their profile right away, and' : number_format($n).' people have it. It leaves their profiles right away, and') }} the course has no badge anymore. This can’t be undone.{{ $n === 0 ? '' : ' Turning it off keeps it for whoever has it.' }}</p>
                @if (CourseBadgesAdmin::there($asked['row']))<div><label class="bga-lab" for="bga-why">Why? {{ $asked['by'] ?? 'Whoever runs the course' }} reads this in the course’s editor</label><textarea class="bga-in" id="bga-why" rows="3" maxlength="280" wire:model="why"></textarea>@error('why')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>@endif
                <div class="bga-end"><button type="button" class="bga-btn" wire:click="keep" autofocus>Keep it</button><button type="submit" class="bga-btn is-danger" wire:loading.attr="disabled" wire:target="takeAway">Take it away</button></div>
            </form>
        </dialog>
    @endif
</div>
</x-filament-panels::page>
