@php
    use Forumwright\Badges\{Badge, Files, Rule, Starter};
    use Forumwright\View\Icons;
    $said = ['posts' => 'posts written', 'replies' => 'replies', 'discussions' => 'discussions started', 'answers' => 'best answers', 'reactions' => 'reactions', 'years' => 'years as a member', 'courses' => 'courses finished', 'group_size' => 'members in a group they run'];
    $how = fn (Badge $b) => $b->rule === null ? 'Given by hand' : ($b->rule === Rule::Posts && ! $b->levels && $b->at1 === 1 ? 'The first discussion or reply' : \Illuminate\Support\Arr::join(array_map(number_format(...), array_values($b->steps())), ', ', ' and ').' '.$said[$b->rule->value]);
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    @if ($screen === 'first')
        <x-forumwright::admin.hero :hero="$hero" />
        @include('badges::admin.places', ['here' => \Forumwright\Badges\Admin\BadgesAdmin::class])
        <section class="bga-card bga-twelve" aria-label="Twelve badges to pick from">
            @foreach (array_keys(Starter::BADGES) as $key)
                @php $b = Starter::make($key); $on = in_array($key, $picks, true); @endphp
                <button type="button" wire:key="p-{{ $key }}" wire:click="pick('{{ $key }}')" aria-pressed="{{ $on ? 'true' : 'false' }}" style="--b: {{ $b->color }}"><span class="bga-box">@if ($on){{ Icons::svg('check', 14) }}@endif</span><img src="data:image/svg+xml;base64,{{ base64_encode(\Forumwright\Badges\Drawing::svg($b->shape, $b->color, $b->picture, $b->levels ? 3 : 0, off: ! $on)) }}" width="92" height="92" alt=""><b>{{ $b->name }}</b><small>{{ $how($b) }}</small></button>
            @endforeach
        </section>
        <section class="bga-card bga-pad"><div class="bga-set"><span><b id="bga-before">Count what people did before today</b><small>Everyone gets what they’ve already earned, a few hundred people a minute.{{ \Forumwright\Badges\Shelf::inBell() ? ' Quietly: one line in their bell, no email.' : '' }}</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $before ? 'true' : 'false' }}" aria-labelledby="bga-before" wire:click="$toggle('before')"><i></i></button></div></section>
        <div class="bga-end"><button type="button" class="bga-btn is-main" wire:click="start" @disabled($picks === [])>{{ $picks === [] ? 'Pick at least one' : trans_choice('{1} Add :count badge|[2,*] Add :count badges', count($picks), ['count' => count($picks)]) }}</button><a class="bga-btn" href="{{ \Forumwright\Badges\Admin\MakeBadge::getUrl() }}">Make my own instead</a></div>
    @else
        <x-forumwright::admin.hero :hero="$hero"><a class="fh-do" href="{{ \Forumwright\Badges\Admin\MakeBadge::getUrl() }}">{{ Icons::svg('plus', 18) }} New badge</a></x-forumwright::admin.hero>
        @include('badges::admin.places', ['here' => \Forumwright\Badges\Admin\BadgesAdmin::class])
        @include('badges::admin.ready')
        <section class="bga-card" aria-label="All badges">
            <div class="bga-head"><span>All badges</span><a class="bga-see" href="{{ route('badges.index') }}">{{ Icons::svg('medal', 18) }}See the page</a></div>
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
    @endif
</div>
</x-filament-panels::page>
