@php
    use Forumwright\Badges\Admin\SettingsAdmin;
    use Forumwright\Badges\{Files, Shelf};
    $face = fn ($u) => $u?->avatar_path ? new \Illuminate\Support\HtmlString('<img src="'.e($u->avatarUrl()).'" alt="">') : ($u?->initials() ?? '?');
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    <x-forumwright::admin.hero :hero="$hero" />
    @include('badges::admin.places', ['here' => SettingsAdmin::class])
    @if (Shelf::besideNames())
    <section class="bga-card"><h3 class="bga-head"><span>Beside names</span></h3><div class="bga-pad bga-form">
        <div><span class="bga-lab" id="bga-beside">How many badges fit beside a name</span><div class="bga-seg" role="group" aria-labelledby="bga-beside">@foreach ([0, 1, 2, 3] as $n)<button type="button" wire:click="$set('set.beside', {{ $n }})" aria-pressed="{{ $set['beside'] === $n ? 'true' : 'false' }}">{{ $n === 0 ? 'None' : $n }}</button>@endforeach</div></div>
        <p class="bga-note bga-by"><span class="bga-face" style="inline-size: 32px; block-size: 32px">{{ $face(auth()->user()) }}</span><b>{{ auth()->user()->display_name }}</b>@foreach ($like->take($set['beside']) as $b)<img src="{{ Files::url($b, 2, small: true) }}" width="20" height="20" alt="">@endforeach <span class="bga-mu bga-sm">2 hours ago</span></p>
        <p class="bga-mu bga-sm">Members pick which ones. Until they do, it’s their newest. Fewer than before deletes nobody’s choice: the others wait.</p></div></section>
    @endif
    <section class="bga-card"><h3 class="bga-head"><span>The badge page</span></h3><div class="bga-pad bga-form">
        <div><span class="bga-lab" id="bga-open">Who can open it</span><div class="bga-seg" role="group" aria-labelledby="bga-open"><button type="button" wire:click="$set('set.guests', true)" aria-pressed="{{ $set['guests'] ? 'true' : 'false' }}">Everyone</button><button type="button" wire:click="$set('set.guests', false)" aria-pressed="{{ $set['guests'] ? 'false' : 'true' }}">Members only</button></div></div>
        @if (class_exists(\Forumwright\Extend\Menu::class))<div class="bga-set"><span><b id="bga-menu">Link in the main menu</b><small>After Forumwright’s own. Everyone who can open the page sees it.</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $set['menu'] ? 'true' : 'false' }}" aria-labelledby="bga-menu" wire:click="$toggle('set.menu')"><i></i></button></div>@endif
        <div class="bga-set"><span><b id="bga-moment">Celebrate when someone earns one</b><small>A short moment on the next page they open. Members can turn it off for themselves.</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $set['moment'] ? 'true' : 'false' }}" aria-labelledby="bga-moment" wire:click="$toggle('set.moment')"><i></i></button></div></div></section>
    <div class="bga-end"><button type="button" class="bga-btn is-main" wire:click="save">Save</button></div>
</div>
</x-filament-panels::page>
