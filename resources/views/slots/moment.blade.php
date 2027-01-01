{{-- The moment: on the next page after earning one. Whoever has no news gets nothing here, and the database one question a minute at most. --}}
@php
    $me = auth()->user();
    $new = $me && app(\Forumwright\Settings\Settings::class)->get('forumwright-badges.moment') && ! request()->routeIs('badges.mine') && app(\Forumwright\Badges\Shelf::class)->news($me)
        ? app(\Forumwright\Badges\Shelf::class)->of($me)->where('seen', false)->sortByDesc('since')->values() : collect();
@endphp
@if ($new->isNotEmpty())
    @php $h = $new[0]->load('giver:id,handle,display_name,anonymized_at'); $one = $new->count() === 1; @endphp
    @include('badges::moment-style')
    <div class="badges-moment is-new" role="status" id="badges-moment" style="--b: {{ $h->badge->color }}">
        <span @class(['badges-moment-m', 'is-many' => ! $one])>@if ($one)@for ($i = 0; $i < 14; $i++)<i style="--a: {{ round($i * 360 / 14) }}deg; --d: {{ $i % 3 * 14 }}px; --h: {{ ['#ffd84d', '#ff6f91', '#57c5f7', '#9be36c'][$i % 4] }}"></i>@endfor{{-- look: confetti --}}@endif
            @foreach ($new->take(3) as $x)<x-badges::medal :badge="$x->badge" :level="$x->level" :number="$x->shown()" :size="$one ? 112 : 78" />@endforeach</span>
        <div class="badges-moment-t">
            <small>{{ ! $one ? __('badges::messages.away') : ($h->given_by !== null && $h->giver && ! $h->giver->anonymized_at ? ($h->given_by === $me->id ? __('badges::messages.gave_yourself') : __('badges::messages.gave_you', ['name' => $h->giver->firstName()])) : __('badges::messages.'.($h->bought ? 'is_yours' : 'earned'))) }}</small>
            <b>{{ $one ? $h->title() : trans_choice('badges::messages.n_new', $new->count(), ['count' => $new->count()]) }}</b>
            <p>{{ $one ? ($h->words !== null ? '“'.$h->words.'”' : app(\Forumwright\Badges\Shelf::class)->reached($me, $h)) : $new->take(3)->map(fn ($x) => $x->badge->name)->join(', ').($new->count() > 3 ? '…' : '') }}</p>
            <div class="badges-moment-do"><a href="{{ $one ? $h->badge->url() : route('badges.of', $me->handle) }}">{{ $one ? __('badges::messages.see_it') : __('badges::messages.see_them') }}</a>
                @if ($one && $h->place !== 1 && ! $h->badge->ofCourse() && app(\Forumwright\Badges\Shelf::class)->beside() > 0)<form method="POST" action="{{ route('badges.choose') }}">@csrf<input type="hidden" name="badge" value="{{ $h->badge_id }}"><input type="hidden" name="from" value="moment"><button name="do" value="beside">{{ __('badges::messages.beside_mine') }}</button></form>@endif</div>
        </div>
        <button type="button" class="badges-moment-x" aria-label="{{ __('badges::messages.close') }}"><x-fw::icon name="close" size="18" /></button>
    </div>
    <script type="module">
        const card = document.getElementById('badges-moment');
        let left = 8000, held = false, timer;
        const go = () => { card.classList.add('is-gone'); setTimeout(() => card.remove(), 260); };
        const seen = () => fetch(@json(route('badges.seen', [], false)), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' }, keepalive: true }).catch(() => {});
        const tick = () => { if (!held && !document.hidden && (left -= 250) <= 0) { clearInterval(timer); go(); } };
        const show = () => { if (document.hidden) return; document.removeEventListener('visibilitychange', show); seen(); timer = setInterval(tick, 250); };
        // A mouse on the card, or the keyboard in it, keeps it there. A finger doesn't: an iPhone never says that it left.
        card.addEventListener('pointerover', e => { held = e.pointerType === 'mouse'; });
        card.addEventListener('pointerleave', () => { held = false; });
        card.addEventListener('focusin', e => { held = e.target.matches(':focus-visible'); });
        card.addEventListener('focusout', () => { held = false; });
        card.querySelector('.badges-moment-x').addEventListener('click', go);
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && card.contains(document.activeElement)) go(); });
        document.addEventListener('visibilitychange', show); show();
    </script>
@endif
