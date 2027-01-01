{{-- What the badges beside a name are. $held: one to three, each with its badge. $theirs: the reader's own. --}}
@foreach ($held as $h)
    @php $n = $h->badge->levels ? ($counts[$h->badge_id][$h->level] ?? 0) : array_sum($counts[$h->badge_id] ?? []); @endphp
    <div style="--b: {{ $h->badge->color }}"><x-badges::medal :badge="$h->badge" :level="$h->level" :number="$h->shown()" size="{{ $held->count() === 1 ? ($h->shown() === null ? 64 : 88) : 46 }}" /><p><b>{{ $h->title() }}</b>@if (($line = $h->badge->lineFor($theirs)) !== '')<span>{{ $line }}</span>@endif
        @if ($n > 0)<small>{{ trans_choice('badges::messages.people_have', $n, ['count' => number_format($n)]) }}</small>@endif</p></div>
@endforeach
