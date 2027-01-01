@php
    use Forumwright\Badges\{Badge, Drawing};
    use Forumwright\View\Icons;
    $rules = ['posts' => ['Posts written', 'Discussions and replies together'], 'replies' => ['Replies', 'In discussions and groups'], 'discussions' => ['Discussions started', ''], 'answers' => ['Best answers', 'Picked by whoever asked'], 'reactions' => ['Reactions received', 'From other people'], 'years' => ['Time as a member', 'In years'], 'courses' => ['Courses finished', ''], 'group_size' => ['A group they run', 'Members in their biggest one']];
    $named = ['hello' => 'Hello', 'mug' => 'Mug', 'bulb' => 'Light bulb', 'heart' => 'Heart', 'tree' => 'Tree', 'cap' => 'Graduation cap', 'lantern' => 'Lantern', 'match' => 'Match', 'rocket' => 'Rocket', 'bouquet' => 'Bouquet', 'ladybug' => 'Ladybug', 'quill' => 'Quill', 'star' => 'Star', 'trophy' => 'Trophy', 'compass' => 'Compass', 'camera' => 'Camera', 'book' => 'Book', 'note' => 'Music', 'palette' => 'Paint', 'crown' => 'Crown', 'peak' => 'Mountain', 'paw' => 'Paw', 'anchor' => 'Anchor', 'key' => 'Key', 'acorn' => 'Acorn'];
    $over = fn (?string $svg) => $svg === null ? '' : $raw(str_replace('<svg ', '<svg style="position: absolute; inset: 0; inline-size: 100%; block-size: 100%" ', $svg));
    $raw = fn (string $svg) => new \Illuminate\Support\HtmlString($svg); // our own drawings, from art.php
    $shapes = ['oak' => 'Oak wreath, always in gold'];
@endphp
<x-filament-panels::page>
<div class="bga">
    @include('badges::admin.style')
    <x-forumwright::admin.hero :hero="$hero" />
    @include('badges::admin.ready')
    <form class="bga-make" wire:submit="save">
        <div>
            <section class="bga-card"><h3 class="bga-head"><span>The badge</span></h3><div class="bga-pad bga-form">
                <div><label class="bga-lab" for="bga-name">Name</label><input class="bga-in" id="bga-name" wire:model.live.debounce.300ms="name" maxlength="40" required>@error('name')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="bga-lab" for="bga-line">In one sentence</label><input class="bga-in" id="bga-line" wire:model.live.debounce.300ms="line" maxlength="160">@error('line')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>
                @if ($ready)<div><label class="bga-lab" for="bga-others">In one sentence, for others</label><input class="bga-in" id="bga-others" wire:model.live.debounce.300ms="lineOthers" maxlength="160" placeholder="{{ $line }}" aria-describedby="bga-others-help"><p class="bga-mu bga-sm" id="bga-others-help" style="margin-block-start: 6px">What people read who don’t have it. Empty: the same as above.</p>@error('lineOthers')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>@endif
                <div><span class="bga-lab" id="bga-shape">Shape</span><div class="bga-opts" role="group" aria-labelledby="bga-shape">@foreach ($art['shapes'] as $key => $d)<button type="button" wire:click="$set('shape', '{{ $key }}')" aria-pressed="{{ $shape === $key ? 'true' : 'false' }}" aria-label="{{ $shapes[$key] ?? ucfirst($key) }}" title="{{ $shapes[$key] ?? ucfirst($key) }}"><svg viewBox="-104 -104 208 208" width="38" height="38" aria-hidden="true">@if ($key === Drawing::WREATH)<path d="{{ $art['parts']['leaves'] }}" fill="currentColor"/><circle r="58" fill="none" stroke="currentColor" stroke-width="16"/>@else<path d="{{ $d }}" fill="currentColor"/>@endif</svg></button>@endforeach</div></div>
                <div><span class="bga-lab" id="bga-color">Color</span><div class="bga-opts bga-colors" role="group" aria-labelledby="bga-color">@foreach (Drawing::COLORS as $key => $h)<button type="button" wire:click="$set('color', '{{ $h }}')" aria-pressed="{{ strtolower($color) === $h ? 'true' : 'false' }}" aria-label="{{ ucfirst($key) }}" title="{{ ucfirst($key) }}" style="--h: {{ $h }}">@if (strtolower($color) === $h){{ Icons::svg('check', 18) }}@endif</button>@endforeach
                    @php $free = ! in_array(strtolower($color), Drawing::COLORS, true); @endphp<label title="A color of your own" @if ($free) aria-pressed="true" style="--h: {{ $hex }}" @endif>{{ Icons::svg($free ? 'check' : 'plus', 18) }}<input type="color" wire:model.live.debounce.250ms="color" aria-label="A color of your own"></label></div>@error('color')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>
                <div><span class="bga-lab" id="bga-picture">Picture</span><div class="bga-opts bga-pics" role="group" aria-labelledby="bga-picture">@foreach ($art['pictures'] as $key => $inner)<button type="button" wire:click="$set('picture', '{{ $key }}')" aria-pressed="{{ $picture === $key && ! $hasOwn ? 'true' : 'false' }}" aria-label="{{ $named[$key] ?? ucfirst($key) }}" title="{{ $named[$key] ?? ucfirst($key) }}" @if ($hasOwn) x-on:click="$wire.dropOwn()" @endif><svg viewBox="-64 -64 128 128" width="44" height="44" aria-hidden="true" style="background: {{ $hex }}"><g transform="scale(.82)">{{ $raw($inner) }}</g></svg></button>@endforeach
                    <label class="is-own" @if ($hasOwn) aria-pressed="true" @endif>{{ Icons::svg('upload', 20) }}<span wire:loading.remove wire:target="own">{{ $hasOwn ? 'Another one' : 'Your own' }}</span><span wire:loading wire:target="own">One moment…</span><input type="file" wire:model="own" accept="image/png,image/jpeg,image/webp" aria-label="A picture of your own"></label>
                    @if ($hasOwn)<button type="button" class="is-own" wire:click="dropOwn">{{ Icons::svg('close', 16) }}<span>Without it</span></button>@endif</div>
                    <p class="bga-mu bga-sm" style="margin-block-start: 8px">Your own picture: a PNG, JPG or WebP. Its middle sits inside the rim like the others.</p>@error('own')<p class="bga-err" role="alert">{{ $message }}</p>@enderror</div>
            </div></section>
            <section class="bga-card"><h3 class="bga-head"><span>How people get it</span></h3><div class="bga-pad bga-form">
                <div class="bga-seg" role="group" aria-label="How people get it"><button type="button" wire:click="$set('auto', true)" aria-pressed="{{ $auto ? 'true' : 'false' }}">{{ Icons::svg('sparkle', 18) }} By itself</button><button type="button" wire:click="$set('auto', false)" aria-pressed="{{ $auto ? 'false' : 'true' }}">{{ Icons::svg('heart', 18) }} We give it</button></div>
                @if ($auto)<div class="bga-rules" role="radiogroup" aria-label="What it’s earned with">@foreach ($rules as $key => [$title, $help])<button type="button" role="radio" aria-checked="{{ $rule === $key ? 'true' : 'false' }}" wire:click="setRule('{{ $key }}')"><i></i><span><b>{{ $title }}</b>@if ($help !== '')<small>{{ $help }}</small>@endif</span></button>@endforeach</div>
                @else<p class="bga-note">{{ Icons::svg('heart', 18) }}<span>Whoever may give badges picks the person and writes a few words on why. You decide who that is under Roles and permissions.@if ($sells) Or sell it: under Payments, in a product’s “What they get”, pick “A badge”.@endif</span></p>
                    @if ($numbers)<div class="bga-set"><span><b id="bga-numbered">Everyone’s own number</b><small>A plate with the number of the purchase it came with, such as 17</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $numbered ? 'true' : 'false' }}" aria-labelledby="bga-numbered" wire:click="$toggle('numbered')"><i></i></button></div>@endif
                @endif
                @if ($plate === null)<div class="bga-set"><span><b id="bga-levels">Three levels</b><small>Bronze, silver and gold, so there’s always a next one</small></span><button type="button" class="bga-sw" role="switch" aria-checked="{{ $levels ? 'true' : 'false' }}" aria-labelledby="bga-levels" wire:click="$toggle('levels')"><i></i></button></div>@endif
                @if ($auto)
                    <div class="bga-nums">@foreach ($shows as $l)<label wire:key="n-{{ $l }}"><img src="{{ $draw($l) }}" width="44" height="44" alt=""><span>{{ $l === 0 ? 'At' : ucfirst(Badge::LEVELS[$l]).' at' }}</span><input class="bga-in" inputmode="numeric" wire:model.live.debounce.400ms="at.{{ $l }}"></label>@endforeach</div>
                    <div @class(['bga-today', 'is-bad' => $wrong]) aria-live="polite">
                        @if ($wrong)<p class="is-bad bga-b">{{ $levels ? 'Each level needs more than the one before.' : 'It needs a number of one or more.' }}</p>
                        @else
                            @php $only = array_map(fn ($i) => max(0, $would[$i] - ($would[$i + 1] ?? 0)), array_keys($would)); @endphp
                            <p>@if ($whole)<b>{{ number_format($would[0]) }} of {{ number_format($counted[1]) }} members</b> would have it today.
                                @else<b>{{ number_format($would[0]) }} members</b> so far. Still counting: {{ number_format($counted[0]) }} of {{ number_format($counted[1]) }} looked at, and this number goes up until we’re through.@endif</p>
                            @if ($would[0] > 0)<div class="bga-bar" aria-hidden="true">@foreach ($only as $i => $n)@if ($n > 0)<i class="is-{{ $levels ? Badge::LEVELS[$i + 1] : 'plain' }}" style="flex: {{ max($n, $would[0] * .06) }}"></i>@endif
                                @endforeach</div>@endif
                            @if ($levels)<p class="bga-mu bga-sm bga-key">@foreach ($only as $i => $n)<span><u class="is-{{ Badge::LEVELS[$i + 1] }}"></u>{{ number_format($n) }} {{ Badge::LEVELS[$i + 1] }}</span>@endforeach</p>@endif
                        @endif
                    </div>
                    @error('at')<p class="bga-err" role="alert">{{ $message }}</p>@enderror
                @endif
            </div></section>
            <div class="bga-end"><button type="submit" class="bga-btn is-main" wire:loading.attr="disabled" wire:target="save, own">Save</button><a class="bga-btn" href="{{ \Forumwright\Badges\Admin\BadgesAdmin::getUrl() }}">Cancel</a></div>
        </div>
        <aside>
            <div class="bga-pre" style="--b: {{ $hex }}"><div>@if ($plate !== null)<span style="position: relative; display: inline-block; line-height: 0"><img src="{{ $draw(0) }}" width="190" height="190" alt="">{{ $raw(str_replace('<svg ', '<svg style="position: absolute; inset: 0; inline-size: 100%; block-size: 100%" ', $plate)) }}</span>@else
                @foreach ($shows as $l)<img src="{{ $draw($l) }}" width="{{ [0 => 168, 1 => 84, 2 => 104, 3 => 124][$l] }}" height="{{ [0 => 168, 1 => 84, 2 => 104, 3 => 124][$l] }}" alt="">@endforeach @endif</div><h2>{{ trim($name) !== '' ? $name : 'Its name' }}</h2><p>{{ $line }}</p>@if (trim($lineOthers) !== '' && trim($lineOthers) !== trim($line))<p style="margin-block-start: 10px"><small>Others read</small><br>{{ $lineOthers }}</p>@endif</div>
            <div class="bga-card bga-pad bga-side">@if (\Forumwright\Badges\Shelf::besideNames())<p class="bga-mu bga-sm">Beside a name</p><p class="bga-by"><b>{{ auth()->user()->display_name }}</b><img src="{{ $draw(min(2, max($shows)), true) }}" width="20" height="20" alt=""></p>@endif
                <p class="bga-mu bga-sm">Not earned yet</p><img src="{{ $draw($shows[0], false, true) }}" width="72" height="72" alt=""></div>
        </aside>
    </form>
</div>
</x-filament-panels::page>
