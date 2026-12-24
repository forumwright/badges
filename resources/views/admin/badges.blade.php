@php
    use Forumwright\Badges\{Badge, Files, Rule, Starter};
    use Forumwright\View\Icons;
    $said = ['posts' => 'posts written', 'replies' => 'replies', 'discussions' => 'discussions started', 'answers' => 'best answers', 'reactions' => 'reactions', 'years' => 'years as a member', 'courses' => 'courses finished', 'group_size' => 'members in a group they run'];
    $how = fn (Badge $b) => $b->rule === null ? 'Given by hand' : ($b->rule === Rule::Posts && ! $b->levels && $b->at1 === 1 ? 'The first discussion or reply' : \Illuminate\Support\Arr::join(array_map(number_format(...), array_values($b->steps())), ', ', ' and ').' '.$said[$b->rule->value]);
    $face = fn ($u) => $u?->avatar_path ? new \Illuminate\Support\HtmlString('<img src="'.e($u->avatarUrl()).'" alt="">') : ($u?->initials() ?? '?');
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    @if ($screen !== 'first')
        <nav class="bga-tabs" aria-label="Badges">@foreach (['badges' => 'Badges', 'history' => 'History', 'settings' => 'Settings'] as $key => $text)<button type="button" wire:click="show('{{ $key }}')" @if ($screen === $key) aria-current="page" @endif>{{ $text }}</button>@endforeach
            <a class="bga-see" href="{{ route('badges.index') }}">{{ Icons::svg('medal', 18) }}See the page</a></nav>
    @endif

    @if ($screen === 'first')
        <x-forumwright::admin.hero :hero="$hero" />
        <section class="bga-card bga-twelve" aria-label="Twelve badges to pick from">
            @foreach (array_keys(Starter::BADGES) as $key)
                @php $b = Starter::make($key); $on = in_array($key, $picks, true); @endphp
                <button type="button" wire:key="p-{{ $key }}" wire:click="pick('{{ $key }}')" aria-pressed="{{ $on ? 'true' : 'false' }}" style="--b: {{ $b->color }}"><span class="bga-box">@if ($on){{ Icons::svg('check', 14) }}@endif</span><img src="data:image/svg+xml;base64,{{ base64_encode(\Forumwright\Badges\Drawing::svg($b->shape, $b->color, $b->picture, $b->levels ? 3 : 0, off: ! $on)) }}" width="92" height="92" alt=""><b>{{ $b->name }}</b><small>{{ $how($b) }}</small></button>
            @endforeach
        </section>
        <section class="bga-card bga-pad"><div class="bga-set"><span><b id="bga-before">Count what people did before today</b><small>Everyone gets what they’ve already earned, a few hundred people a minute.{{ \Forumwright\Badges\Shelf::besideNames() ? ' Quietly: one line in their bell, no email.' : '' }}</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $before ? 'true' : 'false' }}" aria-labelledby="bga-before" wire:click="$toggle('before')"><i></i></button></div></section>
        <div class="bga-end"><button type="button" class="bga-btn is-main" wire:click="start" @disabled($picks === [])>{{ $picks === [] ? 'Pick at least one' : trans_choice('{1} Add :count badge|[2,*] Add :count badges', count($picks), ['count' => count($picks)]) }}</button><a class="bga-btn" href="{{ \Forumwright\Badges\Admin\MakeBadge::getUrl() }}">Make my own instead</a></div>
    @elseif ($screen === 'badges')
        <x-forumwright::admin.hero :hero="$hero"><a class="fh-do" href="{{ \Forumwright\Badges\Admin\MakeBadge::getUrl() }}">{{ Icons::svg('plus', 18) }} New badge</a></x-forumwright::admin.hero>
        <section class="bga-card" aria-label="All badges">
            @foreach ($badges as $b)
                @php $edit = \Forumwright\Badges\Admin\MakeBadge::getUrl(['badge' => $b->id]); $n = array_sum($counts[$b->id] ?? []); @endphp
                <div @class(['bga-row', 'is-off' => ! $b->enabled]) wire:key="b-{{ $b->id }}">
                    <img src="{{ Files::url($b, 3, off: ! $b->enabled) }}" width="60" height="60" alt="">
                    <div class="bga-say"><p><a class="bga-b" href="{{ $edit }}">{{ $b->name }}</a>@if ($b->levels)<span class="bga-lvs" title="Bronze, silver and gold"><i class="is-bronze"></i><i class="is-silver"></i><i class="is-gold"></i></span>@endif</p>@if ($b->line !== '')<p class="bga-mu bga-sm">{{ $b->line }}</p>@endif<p class="bga-how">{{ Icons::svg($b->rule === null ? 'heart' : 'sparkle', 15) }} {{ $how($b) }}</p></div>
                    <span class="bga-n"><b>{{ number_format($n) }}</b> <small>{{ $n === 1 ? 'person' : 'people' }}</small></span>
                    <button type="button" class="bga-sw" role="switch" aria-checked="{{ $b->enabled ? 'true' : 'false' }}" aria-label="{{ $b->name }}" wire:click="turn({{ $b->id }})"><i></i></button>
                    <div class="bga-menu" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                        <button type="button" class="bga-dots" aria-label="More about {{ $b->name }}" x-bind:aria-expanded="open" x-on:click="open = ! open">{{ Icons::svg('more', 20) }}</button>
                        <div x-show="open" x-cloak>
                            <a href="{{ $edit }}">{{ Icons::svg('edit', 18) }}Change it</a>
                            @if ($b->enabled)<a href="{{ $b->url() }}">{{ Icons::svg('users', 18) }}Who has it</a><a href="{{ route('badges.give', ['badge' => $b->id]) }}">{{ Icons::svg('medal', 18) }}Give it to someone</a>@endif
                            @if (! $loop->first)<button type="button" wire:click="up({{ $b->id }})" x-on:click="open = false">{{ Icons::svg('arrow-up', 18) }}Move up</button>@endif
                            <button type="button" class="is-bad" wire:click="delete({{ $b->id }})" wire:confirm="{{ $n > 0 ? 'Delete '.$b->name.'? '.($n === 1 ? 'One person has' : number_format($n).' people have').' it, and it goes for all of them. This can’t be undone. Turning it off keeps everything.' : 'Delete '.$b->name.'? This can’t be undone.' }}">{{ Icons::svg('trash', 18) }}Delete</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
    @elseif ($screen === 'history')
        <section class="bga-card" aria-label="History">
            <div class="bga-head"><span>What happened, and who did it</span><input type="search" class="bga-find" wire:model.live.debounce.350ms="who" placeholder="Member or badge" aria-label="Member or badge"></div>
            @forelse ($lines as $l)
                <div class="bga-row" wire:key="h-{{ $l->id }}">
                    <img src="{{ Files::url($l->badge, (int) $l->level, off: $l->what === 'taken') }}" width="46" height="46" alt="">
                    <div class="bga-say"><p><span class="bga-face">{{ $face($l->member) }}</span><b>{{ $l->member?->display_name }}</b> <span class="bga-mu bga-sm">{{ $l->badge->title((int) $l->level) }}</span></p>
                        <p @class(['bga-sm', 'is-bad' => $l->what === 'taken', 'bga-mu' => $l->what !== 'taken'])>@if ($l->what === 'earned')Earned{{ $l->number !== null ? ': '.number_format($l->number).' '.trans_choice('badges::messages.unit.'.($l->badge->rule->value ?? 'posts'), (int) $l->number) : '' }}@else{{ $l->what === 'given' ? 'Given by ' : 'Taken back by ' }}{{ $l->by }}@if ($l->why !== null): {{ $l->what === 'given' ? '“'.$l->why.'”' : $l->why }}@endif @endif</p></div>
                    <time class="bga-date bga-mu bga-sm" datetime="{{ $l->created_at }}">{{ \Illuminate\Support\Carbon::parse($l->created_at)->diffForHumans() }}</time>
                </div>
            @empty<p class="bga-pad bga-mu">{{ trim($who) === '' ? 'Nothing has happened yet.' : 'Nothing found for “'.$who.'”.' }}</p>@endforelse
        </section>
        {{ $lines->links() }}
    @else
        @if (\Forumwright\Badges\Shelf::besideNames())
        <section class="bga-card"><h3 class="bga-head"><span>Beside names</span></h3><div class="bga-pad bga-form">
            <div><span class="bga-lab" id="bga-beside">How many badges fit beside a name</span><div class="bga-seg" role="group" aria-labelledby="bga-beside">@foreach ([0, 1, 2, 3] as $n)<button type="button" wire:click="$set('set.beside', {{ $n }})" aria-pressed="{{ $set['beside'] === $n ? 'true' : 'false' }}">{{ $n === 0 ? 'None' : $n }}</button>@endforeach</div></div>
            <p class="bga-note bga-by"><span class="bga-face" style="inline-size: 32px; block-size: 32px">{{ $face(auth()->user()) }}</span><b>{{ auth()->user()->display_name }}</b>@foreach ($like->take($set['beside']) as $b)<img src="{{ Files::url($b, 2, small: true) }}" width="20" height="20" alt="">@endforeach <span class="bga-mu bga-sm">2 hours ago</span></p>
            <p class="bga-mu bga-sm">Members pick which ones. Until they do, it’s their newest. Fewer than before deletes nobody’s choice: the others wait.</p></div></section>
        @endif
        <section class="bga-card"><h3 class="bga-head"><span>The badge page</span></h3><div class="bga-pad bga-form">
            <div><span class="bga-lab" id="bga-open">Who can open it</span><div class="bga-seg" role="group" aria-labelledby="bga-open"><button type="button" wire:click="$set('set.guests', true)" aria-pressed="{{ $set['guests'] ? 'true' : 'false' }}">Everyone</button><button type="button" wire:click="$set('set.guests', false)" aria-pressed="{{ $set['guests'] ? 'false' : 'true' }}">Members only</button></div></div>
            @if (class_exists(\Forumwright\Extend\Menu::class) && \Forumwright\Badges\Shelf::besideNames())<div class="bga-set"><span><b id="bga-menu">Link in the main menu</b><small>After Forumwright’s own. Everyone who can open the page sees it.</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $set['menu'] ? 'true' : 'false' }}" aria-labelledby="bga-menu" wire:click="$toggle('set.menu')"><i></i></button></div>@endif
            <div class="bga-set"><span><b id="bga-moment">Celebrate when someone earns one</b><small>A short moment on the next page they open. Members can turn it off for themselves.</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $set['moment'] ? 'true' : 'false' }}" aria-labelledby="bga-moment" wire:click="$toggle('set.moment')"><i></i></button></div></div></section>
        <div class="bga-end"><button type="button" class="bga-btn is-main" wire:click="save">Save</button></div>
    @endif
</div>
</x-filament-panels::page>
