<div class="badges-two">
    @include('badges::moment-style')
    <x-fw::card>
        <form class="badges-form" wire:submit="give">
            <div>
                <label class="badges-label" for="badges-q">{{ __('badges::messages.give_to') }}</label>
                @if ($people->isNotEmpty())<div class="badges-to" style="margin-block-end: 8px">@foreach ($people as $p)<span wire:key="to-{{ $p->id }}"><x-fw::avatar :member="$p" :size="30" alt="" />{{ $p->display_name }}<button type="button" wire:click="drop({{ $p->id }})" aria-label="{{ __('badges::messages.give_drop', ['name' => $p->display_name]) }}"><x-fw::icon name="close" size="15" /></button></span>@endforeach</div>@endif
                <x-fw::input id="badges-q" wire:model.live.debounce.250ms="q" autocomplete="off" :placeholder="__('badges::messages.give_add')" />
                @if ($found->isNotEmpty())<div class="fw-card badges-found">@foreach ($found as $p)<button type="button" wire:key="found-{{ $p->id }}" wire:click="add({{ $p->id }})"><x-fw::avatar :member="$p" :size="32" alt="" /><span>{{ $p->display_name }} <span class="badges-muted"><bdi dir="ltr">{{ '@'.$p->handle }}</bdi></span></span></button>@endforeach</div>@endif
                @error('to')<p class="badges-wrong" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <span class="badges-label" id="badges-which">{{ __('badges::messages.give_which_one') }}</span>
                @foreach (array_filter([$hand, $more ? $earned : null]) as $some)
                    <div class="badges-tray" role="group" aria-labelledby="badges-which" @if (! $loop->first) style="margin-block-start: 10px" @endif>
                        @foreach ($some as $b)<button type="button" wire:key="b-{{ $b->id }}" wire:click="pick({{ $b->id }})" aria-pressed="{{ $badge === $b->id ? 'true' : 'false' }}"><x-badges::medal :badge="$b" :level="$badge === $b->id ? $level : 3" size="76" /><span>{{ $b->name }}</span></button>@endforeach
                    </div>
                @endforeach
                @if (! $more && $earned->isNotEmpty())<p><button type="button" class="fw-btn fw-btn-quiet" style="padding-inline: 0; color: var(--fw-accent)" wire:click="$set('more', true)">{{ __('badges::messages.give_earned') }}<x-fw::icon name="chevron-down" size="16" /></button></p>@endif
                @error('badge')<p class="badges-wrong" role="alert">{{ $message }}</p>@enderror
            </div>
            @if ($picked?->levels)<x-fw::choice :label="__('badges::messages.give_level')" name="level" wire:model.live="level" :options="collect(\Forumwright\Badges\Badge::LEVELS)->map(fn ($l) => \Illuminate\Support\Str::ucfirst(__('badges::messages.level_'.$l)))->all()" />@endif
            <x-fw::field name="words" :label="__('badges::messages.give_why')" :help="__('badges::messages.give_why_help')"><x-fw::textarea rows="3" maxlength="280" wire:model.live.debounce.400ms="words" /></x-fw::field>
            <div class="badges-bar"><x-fw::button type="submit" wire:loading.attr="disabled" wire:target="give">{{ $picked ? __('badges::messages.give_do', ['badge' => $picked->name]) : __('badges::messages.give') }}</x-fw::button><x-fw::button look="quiet" :href="$back !== '' ? url($back) : route('badges.index')">{{ __('badges::messages.cancel') }}</x-fw::button></div>
        </form>
    </x-fw::card>
    @if ($picked)
        <aside><p class="badges-label badges-muted badges-small" style="margin-block-end: 9px">{{ __('badges::messages.give_see') }}</p>
            <div class="badges-moment is-in" style="--b: {{ $picked->color }}"><span class="badges-moment-m"><x-badges::medal :badge="$picked" :level="$level" size="104" /></span><div class="badges-moment-t"><small>{{ __('badges::messages.gave_you', ['name' => auth()->user()->firstName()]) }}</small><b>{{ $picked->title($level) }}</b>@if (trim($words) !== '')<p>“{{ $words }}”</p>@endif</div></div></aside>
    @endif
</div>
