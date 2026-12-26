<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Illuminate\Support\HtmlString;

/** What stands beside members' names: one question for everybody on the page. Its little card is loaded when somebody points at it. */
final class Beside
{
    /** Set once a page has a badge beside a name: only then it gets the card's few lines of script. */
    public bool $used = false;

    public function __construct(private readonly Shelf $shelf) {}

    /**
     * @param  list<int>  $ids
     * @return array<int, HtmlString> member => their badges, as one link
     */
    public function names(array $ids, ?User $reader): array
    {
        $most = $this->shelf->beside();
        if ($most === 0 || $ids === [] || ! $this->shelf->open($reader) || $this->shelf->badges()->isEmpty()) {
            return [];
        }
        $ids = array_diff($ids, $this->shelf->blocked($reader));
        $out = [];
        foreach ($this->shelf->placed($ids)->groupBy('user_id') as $id => $held) {
            $out[$id] = $this->link($held->take($most)->all());
        }
        $this->used = $this->used || $out !== [];

        return $out;
    }

    /** @param non-empty-list<Held> $held */
    private function link(array $held): HtmlString
    {
        $first = $held[0];
        $names = implode(', ', array_map(fn (Held $h) => $h->badge->title($h->level), $held));
        $pictures = implode('', array_map(fn (Held $h) => '<img src="'.e(Files::url($h->badge, $h->level, small: true)).'" width="20" height="20" alt="" loading="lazy" decoding="async" style="will-change: transform">', $held)); // components/medal.blade.php says why

        return new HtmlString('<a class="badges-beside" style="display:inline-flex;gap:3px;vertical-align:-4px" data-badges="'.$first->user_id.'" href="'
            .e(count($held) === 1 ? $first->badge->url() : route('badges.of', $first->getAttribute('handle'))).'" aria-label="'.e($names).'">'.$pictures.'</a>');
    }
}
