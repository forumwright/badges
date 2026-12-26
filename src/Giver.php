<?php

namespace Forumwright\Badges;

use Forumwright\Notifications\Tell;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;

/** Gives what a rule says somebody has earned: many people in a fixed number of queries. Call it inside a transaction. */
final class Giver
{
    public function __construct(private readonly ConnectionInterface $db) {}

    /**
     * @param  Collection<int, Badge>  $badges  with a rule, and turned on
     * @param  array<int, array<string, int>>  $numbers  member => Rule => number
     * @param  bool  $before  for what they did before: told in one line, and never by email
     * @return int how many were given, or went up a level
     */
    public function check(Collection $badges, array $numbers, bool $before = false): int
    {
        if ($numbers === [] || $badges->isEmpty()) {
            return 0;
        }
        $held = Held::query()->whereIn('user_id', array_keys($numbers))->get()->groupBy('user_id');
        $choices = $this->db->table('forumwright_badges_members')->whereIn('user_id', array_keys($numbers))->get(['user_id', 'chose', 'moment'])->keyBy('user_id');
        $now = now();
        $new = $up = $history = $news = $places = [];
        foreach ($numbers as $user => $has) {
            $theirs = ($held[$user] ?? collect())->keyBy('badge_id');
            $mine = [];
            foreach ($badges as $badge) {
                $number = $has[$badge->rule->value] ?? 0;
                $level = $badge->levelAt($number);
                $old = $theirs[$badge->id] ?? null;
                if ($level === null || $old?->taken_at !== null || ($old !== null && $old->level >= $level)) {
                    continue;
                }
                if ($old === null) {
                    $mine[$badge->id] = ['badge_id' => $badge->id, 'user_id' => $user, 'level' => $level, 'since' => $now, 'place' => null];
                } else {
                    $up[$level][] = $old->id;
                }
                $history[] = ['badge_id' => $badge->id, 'user_id' => $user, 'what' => 'earned', 'level' => $level, 'number' => $number, 'before' => $before, 'created_at' => $now];
                $news[$user] = ($news[$user] ?? 0) + 1;
            }
            if ($mine !== [] && ! ($choices[$user]->chose ?? false)) {
                [$mine, $moved] = $this->newestFirst($mine, $theirs);
                foreach ($moved as $id => $place) {
                    $places[$place ?? 0][] = $id;
                }
            }
            array_push($new, ...array_values($mine));
        }
        if ($history === []) {
            return 0;
        }
        foreach (array_chunk($new, 500) as $some) {
            $this->db->table('forumwright_badges_held')->insertOrIgnore($some); // given by hand in this very moment: that one stays
        }
        foreach ($up as $level => $ids) {
            Held::query()->whereKey($ids)->update(['level' => $level, 'since' => $now, 'seen' => false]);
        }
        foreach ($places as $place => $ids) {
            Held::query()->whereKey($ids)->update(['place' => $place ?: null]);
        }
        foreach (array_chunk($history, 500) as $some) {
            $this->db->table('forumwright_badges_history')->insert($some);
        }
        $this->tell($history, $before);
        $this->news(array_filter($news, fn (int $n, int $user) => (bool) ($choices[$user]->moment ?? true), ARRAY_FILTER_USE_BOTH));

        return count($history);
    }

    /**
     * A course's badge, for whoever finished it. Once for each: who has it already, or had it taken back, is left out. The caller holds
     * the course's row in this transaction, so nobody else is giving it out at the same moment.
     *
     * @param  array<int, \DateTimeInterface>  $finished  member => when
     * @param  bool  $before  some time ago: one line in the bell, no email, and no moment
     * @return list<int> who got it
     */
    public function course(Badge $badge, array $finished, bool $before = false): array
    {
        $new = array_diff_key($finished, Held::query()->where('badge_id', $badge->id)->whereIn('user_id', array_keys($finished))->pluck('id', 'user_id')->all());
        if ($new === []) {
            return [];
        }
        $ids = array_keys($new);
        $this->db->table('forumwright_badges_held')->insert(array_map(fn (int $user) => ['badge_id' => $badge->id, 'user_id' => $user, 'level' => 0, 'since' => $new[$user], 'seen' => $before], $ids));
        $this->db->table('forumwright_badges_history')->insert(array_map(fn (int $user) => ['badge_id' => $badge->id, 'user_id' => $user, 'what' => 'earned', 'level' => 0, 'before' => $before, 'created_at' => now()], $ids));
        if ($before) {
            Shelf::inBell() && app(Tell::class)->members($ids, BadgeNews::KIND, about: $badge->id.':0');

            return $ids;
        }
        $members = $this->db->table('forumwright_badges_members');
        $members->clone()->insertOrIgnore(array_map(fn (int $user) => ['user_id' => $user], $ids)); // not counted yet
        $this->news(array_fill_keys($members->clone()->whereIn('user_id', $ids)->where('moment', true)->pluck('user_id')->all(), 1));
        foreach (Shelf::inBell() ? $ids : [] as $user) {
            app(Tell::class)->member($user, BadgeNews::KIND, about: $badge->id.':0');
        }

        return $ids;
    }

    /**
     * In the bell, and by email for whoever wants it. It stands inside the step's transaction: rolled back, nobody hears of it.
     *
     * @param  list<array<string, mixed>>  $history
     */
    private function tell(array $history, bool $before): void
    {
        if (! Shelf::inBell()) {
            return; // no notifications for extensions yet
        }
        if ($before) {
            foreach (array_chunk(array_values(array_unique(array_column($history, 'user_id'))), 500) as $some) {
                app(Tell::class)->members($some, BadgeNews::KIND, about: BadgeNews::BEFORE);
            }

            return;
        }
        foreach ($history as $h) {
            app(Tell::class)->member($h['user_id'], BadgeNews::KIND, about: $h['badge_id'].':'.$h['level']);
        }
    }

    /**
     * Until somebody chooses, their newest badges stand beside their name.
     *
     * @param  array<int, array<string, mixed>>  $new
     * @param  Collection<int, Held>  $old
     * @return array{array<int, array<string, mixed>>, array<int, int|null>} the new ones with their place, and held.id => place for old ones that move
     */
    private function newestFirst(array $new, Collection $old): array
    {
        uasort($new, fn (array $a, array $b) => $b['level'] <=> $a['level']);
        $place = 1;
        foreach ($new as &$row) {
            $row['place'] = $place <= 3 ? $place++ : null;
        }
        unset($row);
        $moved = [];
        foreach ($old->whereNotNull('place')->sortBy('place') as $held) {
            $moved[$held->id] = $place <= 3 ? $place++ : null;
        }

        return [$new, $moved];
    }

    /** @param array<int, int> $news member => how many new ones; each has a row among the members already */
    public function news(array $news): void
    {
        $column = $this->db->getQueryGrammar()->wrap('news');
        $by = [];
        foreach ($news as $user => $n) {
            $by[$n][] = $user;
        }
        foreach ($by as $n => $users) {
            $this->db->table('forumwright_badges_members')->whereIn('user_id', $users)->update(['news' => $this->db->raw("case when {$column} > 90 then {$column} else {$column} + ".(int) $n.' end')]);
        }
    }
}
