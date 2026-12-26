@php
    use Forumwright\Badges\{CourseBadges, Drawing};
    $t = fn (string $key, array $with = []) => __('badges::messages.course.'.$key, $with);
    $raw = fn (string $svg) => new \Illuminate\Support\HtmlString($svg); // our own drawings, from art.php
    $free = ! in_array($hex, Drawing::COLORS, true);
@endphp
<form class="bgc-make" wire:submit="save">
    <div>
        <section class="bgc-card bgc-form">
            <x-fw::field name="name" :label="$t('name')"><x-fw::input wire:model="name" maxlength="40" required autocomplete="off" /></x-fw::field>
            <x-fw::field name="line" :label="$t('line')"><x-fw::textarea class="bgc-line" wire:model="line" rows="1" maxlength="160" x-on:keydown.enter.prevent="$el.form.requestSubmit()" /></x-fw::field>
            <div><span class="bgc-lab" id="bgc-shape">{{ $t('shape') }}</span><div class="bgc-opts" role="group" aria-labelledby="bgc-shape">@foreach ($art['shapes'] as $key => $d)<button type="button" wire:key="s-{{ $key }}" wire:click="$set('shape', '{{ $key }}')" aria-pressed="{{ $shape === $key ? 'true' : 'false' }}" aria-label="{{ $t('shapes.'.$key) }}" title="{{ $t('shapes.'.$key) }}"><svg viewBox="-104 -104 208 208" width="38" height="38" aria-hidden="true"><path d="{{ $d }}" fill="currentColor"/></svg></button>@endforeach</div>
                @error('shape')<p class="bgc-err" role="alert">{{ $message }}</p>@enderror</div>
            <div><span class="bgc-lab" id="bgc-color">{{ $t('color') }}</span><div class="bgc-opts bgc-colors" role="group" aria-labelledby="bgc-color">@foreach (Drawing::COLORS as $key => $h)<button type="button" wire:key="c-{{ $key }}" wire:click="$set('color', '{{ $h }}')" aria-pressed="{{ $hex === $h ? 'true' : 'false' }}" aria-label="{{ $t('colors.'.$key) }}" title="{{ $t('colors.'.$key) }}" style="--h: {{ $h }}">@if ($hex === $h)<x-fw::icon name="check" size="19" />@endif</button>@endforeach
                <label title="{{ $t('color_own') }}" @if ($free) class="is-on" style="--h: {{ $hex }}" @endif><x-fw::icon :name="$free ? 'check' : 'plus'" size="19" /><input type="color" wire:model.live.debounce.250ms="color" aria-label="{{ $t('color_own') }}"></label></div>
                @error('color')<p class="bgc-err" role="alert">{{ $message }}</p>@enderror</div>
            <div><span class="bgc-lab" id="bgc-picture">{{ $t('picture') }}</span><div class="bgc-opts bgc-pics" role="group" aria-labelledby="bgc-picture">
                @if ($theirs !== null && ! $isOwn)<button type="button" class="is-own" wire:key="own-back" wire:click="pickOwn" aria-pressed="false"><img src="{{ $theirs }}" width="42" height="42" alt="">{{ $t('own') }}</button>
                @elseif ($may)<label @class(['is-own', 'is-on' => $isOwn]) wire:key="own-pick" title="{{ $t('own_pick') }}">@if ($isOwn)<img src="{{ $theirs }}" width="42" height="42" alt="">@else<i><x-fw::icon name="upload" size="20" /></i>@endif<span wire:loading.remove wire:target="own">{{ $t('own') }}</span><span wire:loading wire:target="own">{{ $t('own_wait') }}</span><input type="file" wire:model="own" data-fw-smaller="8192" accept="image/png,image/jpeg,image/webp" aria-label="{{ $t($isOwn ? 'own_other' : 'own_pick') }}"></label>
                @elseif ($isOwn)<span class="is-own is-on" wire:key="own-is"><img src="{{ $theirs }}" width="42" height="42" alt="">{{ $t('own') }}</span>@endif
                @foreach ($art['pictures'] as $key => $inner)<button type="button" wire:key="p-{{ $key }}" wire:click="pick('{{ $key }}')" aria-pressed="{{ $picture === $key && ! $isOwn ? 'true' : 'false' }}" aria-label="{{ $t('pictures.'.$key) }}" title="{{ $t('pictures.'.$key) }}"><svg viewBox="-64 -64 128 128" width="44" height="44" aria-hidden="true" style="background: {{ $hex }}"><g transform="scale(.82)">{{ $raw($inner) }}</g></svg></button>@endforeach</div>
                @error('own')<p class="bgc-err" role="alert">{{ $message }}</p>@enderror @error('picture')<p class="bgc-err" role="alert">{{ $message }}</p>@enderror</div>
            <div class="bgc-kept"><span aria-hidden="true"><i><svg viewBox="-104 -104 208 208" width="22" height="22"><path d="{{ $all['shapes']['shield'] }}" fill="currentColor"/></svg></i>@foreach (['crown', 'key'] as $key)<i><svg viewBox="-64 -64 128 128" width="25" height="25">{{ $raw($all['pictures'][$key]) }}</svg></i>@endforeach</span><span>{{ $t('kept') }}</span></div>
        </section>
        @if ($finished > 0)<section class="bgc-card bgc-set"><span><b id="bgc-earlier">{{ trans_choice('badges::messages.course.earlier', $finished, ['count' => number_format($finished)]) }}</b><small id="bgc-earlier-help">{{ $t('earlier_help') }}</small></span><button type="button" class="bgc-sw" role="switch" wire:click="$toggle('earlier')" aria-checked="{{ $earlier ? 'true' : 'false' }}" aria-labelledby="bgc-earlier" aria-describedby="bgc-earlier-help"></button></section>@endif
        @error('save')<x-fw::notice tone="danger" role="alert" :title="$message" />@enderror
        <div class="bgc-do"><x-fw::button type="submit" wire:loading.attr="disabled" wire:target="save, own">{{ $t('save') }}</x-fw::button><x-fw::button look="ghost" class="bgc-plain" :href="route('badges.course', $course->slug)">{{ $t('cancel') }}</x-fw::button></div>
    </div>
    <aside>
        <div class="bgc-stage bgc-pre" style="--b: {{ $hex }}"><div><img src="{{ $look }}" width="208" height="208" alt=""><h2 x-text="$wire.name.trim() || @js($t('name_yours'))">{{ trim($name) !== '' ? $name : $t('name_yours') }}</h2><p x-text="$wire.line">{{ $line }}</p><small><x-fw::icon name="cap" size="16" /><span>{{ $t('for', ['course' => $course->title]) }}</span></small></div></div>
        <div class="bgc-card bgc-two"><div><small>{{ $t('halfway') }}</small><span class="bgc-fill" style="--p: 53"><img src="{{ $pale }}" width="92" height="92" alt=""><img src="{{ $look }}" width="92" height="92" alt=""></span></div><div><small>{{ $t('on_profile') }}</small><img src="{{ $look }}" width="92" height="92" alt=""><b x-text="$wire.name.trim() || @js($t('name_yours'))">{{ trim($name) !== '' ? $name : $t('name_yours') }}</b><small>{{ $course->title }}</small></div></div>
    </aside>
</form>
