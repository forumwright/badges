<div class="badges-two">
    @include('badges::moment-style')
    <x-fw::card>
        <form class="badges-form" wire:submit="give">
            <div>
                <label class="badges-label" for="badges-q">{{ __('badges::messages.give_to') }}</label>
                @if ($people->isNotEmpty())<div class="badges-to" style="margin-block-end: 8px">@foreach ($people as $p)<span wire:key="to-{{ $p->id }}"><x-fw::avatar :member="$p" :size="30" alt="" />{{ $p->display_name }}<button type="button" wire:click="drop({{ $p->id }})" aria-label="{{ __('badges::messages.give_drop', ['name' => $p->display_name]) }}"><x-fw::icon name="close" size="15" /></button></span>@endforeach</div>@endif
                {{-- The list lies over the page. What the script says about it (open, which one) is said again after every answer: Livewire puts the page's own back. --}}
                <div class="badges-pick" x-data="badgesPick" x-on:click.outside="close()" x-on:focusout="$el.contains($event.relatedTarget) || close()">
                    <x-fw::input id="badges-q" x-ref="q" wire:model.live.debounce.250ms="q" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-haspopup="listbox" aria-controls="badges-found" aria-describedby="badges-why" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="done" :placeholder="__('badges::messages.give_add')"
                        x-on:focus="show()" x-on:click="show()" x-on:input="show()" x-on:keydown="key($event)" />
                    <ul @class(['fw-card badges-found', 'is-empty' => $found->isEmpty()]) id="badges-found" role="listbox" aria-label="{{ __('badges::messages.give_list') }}" x-ref="list" x-show="open" style="display: none" wire:key="list-{{ md5($typed.'|'.$found->pluck('id')->implode(',')) }}" data-typed="{{ $typed === '' ? '' : '1' }}" x-init="$nextTick(() => mark())" x-on:mousedown.prevent>
                        @foreach ($found as $p)<li role="option" id="badges-found-{{ $loop->index }}" aria-selected="false" data-id="{{ $p->id }}" x-on:click="pick({{ $p->id }})"><x-fw::avatar :member="$p" :size="36" alt="" /><span><b>{{ $p->display_name }}@if ($p->id === auth()->id()) <span class="badges-chip">{{ __('badges::messages.you') }}</span>@endif</b><bdi dir="ltr" class="badges-muted">{{ '@'.$p->handle }}</bdi></span></li>@endforeach</ul>
                    <div id="badges-why" role="status">@if ($why !== null && ! $errors->has('to'))<p class="badges-why">{{ $why }}</p>@elseif ($typed !== '' && $found->isNotEmpty())<span class="badges-heard">{{ trans_choice('badges::messages.give_found', $found->count(), ['count' => $found->count()]) }}</span>@endif</div>
                </div>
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
            <div class="badges-moment is-in" style="--b: {{ $picked->color }}"><span class="badges-moment-m"><x-badges::medal :badge="$picked" :level="$level" size="104" /></span><div class="badges-moment-t"><small>{{ $people->count() === 1 && $people->first()->id === auth()->id() ? __('badges::messages.gave_yourself') : __('badges::messages.gave_you', ['name' => auth()->user()->firstName()]) }}</small><b>{{ $picked->title($level) }}</b>@if (trim($words) !== '')<p>“{{ $words }}”</p>@endif</div></div></aside>
    @endif
    @script
    <script>
        // Who gets it: a field with a list. Arrows go through it, Enter picks, Escape closes.
        Alpine.data('badgesPick', () => ({
            open: false,
            at: null, // the one the arrows are on
            items() { return [...this.$refs.list.children]; },
            show() { this.open = true; this.at = null; this.mark(); this.$nextTick(() => this.room()); },
            close() { this.open = false; this.at = null; this.mark(); },
            pick(id) { this.$wire.add(id); this.$refs.q.focus({ preventScroll: true }); this.close(); },
            // With something typed, the first one is what Enter takes.
            now() { return this.at ?? (this.$refs.list.dataset.typed ? 0 : -1); },
            mark() {
                const items = this.items(), now = this.now(), field = this.$refs.q;
                items.forEach((item, i) => item.setAttribute('aria-selected', i === now));
                field.setAttribute('aria-expanded', this.open && items.length > 0);
                if (this.open && items[now]) { field.setAttribute('aria-activedescendant', items[now].id); this.at === null || items[now].scrollIntoView({ block: 'nearest' }); }
                else field.removeAttribute('aria-activedescendant');
            },
            key(e) {
                if (e.isComposing) return; // Enter ends a word in Japanese or Chinese first
                const last = this.items().length - 1;
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!this.open) this.show();
                    else this.at = Math.max(0, Math.min(last, this.now() + (e.key === 'ArrowDown' ? 1 : -1)));
                    this.mark();
                } else if (e.key === 'Enter') {
                    e.preventDefault(); // never the whole form
                    const item = this.open && this.at !== null ? this.items()[this.at] : null;
                    if (item) this.pick(Number(item.dataset.id));
                    else if (this.$refs.q.value.trim() !== '') this.$wire.take().then(() => { if (this.$refs.q.value === '') this.close(); }); // the server knows what's typed by now
                } else if (e.key === 'Escape' && this.open) { e.preventDefault(); e.stopPropagation(); this.close(); }
            },
            // On a phone the keyboard takes the lower half: the field goes up, and the list ends where the keyboard begins.
            room() {
                const view = window.visualViewport, field = this.$refs.q.getBoundingClientRect(), end = view ? view.offsetTop + view.height : innerHeight;
                if (matchMedia('(pointer: coarse)').matches && end - field.bottom < 250) window.scrollBy(0, field.top - 84);
                const left = end - this.$refs.q.getBoundingClientRect().bottom - 14;
                document.documentElement.style.setProperty('--badges-room', Math.max(170, left) + 'px');
            },
            init() { this.sized = () => this.open && this.room(); window.visualViewport?.addEventListener('resize', this.sized); },
            destroy() { window.visualViewport?.removeEventListener('resize', this.sized); },
        }));
    </script>
    @endscript
</div>
