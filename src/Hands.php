<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Forumwright\Notifications\Tell;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Giving a badge by hand or with a purchase and taking one back, and what a member chooses to show. Whoever calls this has checked the permission.
 *
 * Every step here writes first and looks then. So two people at once wait for each other, on SQLite too: it knows no "for update", and
 * whoever looks first there is turned away when it comes to writing.
 */
final class Hands
{
    public function __construct(private readonly ConnectionInterface $db, private readonly Giver $giver) {}

    /** @return bool false when they have it already, at this level or a higher one */
    public function give(Badge $badge, User $to, int $level, ?string $words, User $by): bool
    {
        return $this->land($badge, $to, $level, $words, $by);
    }

    /** It comes with something they bought. @return bool false when they have it already */
    public function sell(Badge $badge, User $to): bool
    {
        return $this->land($badge, $to, $badge->levels ? 1 : 0, null, null);
    }

    /** @param User|null $by empty: it came with a purchase */
    private function land(Badge $badge, User $to, int $level, ?string $words, ?User $by): bool
    {
        $given = $this->db->transaction(function () use ($badge, $to, $level, $words, $by): bool {
            $this->db->table('forumwright_badges_members')->insertOrIgnore(['user_id' => $to->id]); // not counted yet
            // First the row, then its lock. Locked before it's there, MySQL holds the place beside it too, and two people who get the same badge at once stop each other.
            $row = ['badge_id' => $badge->id, 'user_id' => $to->id];
            $new = $this->db->table('forumwright_badges_held')->insertOrIgnore($row + ['level' => $level, 'since' => now()]) === 1;
            $held = Held::query()->where($row)->lockForUpdate()->firstOrFail();
            if (! $new && $held->taken_at === null && $held->level >= $level) {
                return false;
            }
            $bought = $by === null || ($held->taken_at === null && $held->bought); // a higher level by hand leaves the purchase with it
            $held->forceFill(['level' => $level, 'since' => now(), 'given_by' => $by?->id, 'words' => $words, 'taken_at' => null, 'seen' => false]
                + (array_key_exists('bought', $held->getAttributes()) ? ['bought' => $bought, 'number' => $by !== null && $bought ? $held->number : null] : []))->save(); // without them: Held::ready()
            $this->place($to, $held);
            $this->note($badge, $to, $by === null ? 'bought' : 'given', $level, $words, $by);
            $this->tell($held, $by);

            return true;
        }, 3); // nothing leaves the database before it's through, so it may be tried again
        Shelf::forgetCounts();

        return $given;
    }

    /** Until they choose, their newest stands beside their name. */
    private function place(User $to, Held $held): void
    {
        if (! $this->db->table('forumwright_badges_members')->where('user_id', $to->id)->value('chose')) {
            $this->order($to, [$held->id, ...$this->placed($to)->modelKeys()]);
        }
    }

    private function tell(Held $held, ?User $by): void
    {
        if (Shelf::inBell()) {
            app(Tell::class)->member($held->user_id, BadgeNews::KIND, about: $held->badge_id.':'.$held->level, by: $by);
        }
        if ($this->db->table('forumwright_badges_members')->where('user_id', $held->user_id)->value('moment')) {
            $this->giver->news([$held->user_id => 1]);
        }
    }

    /**
     * One that came with a purchase and went with it is back, with the day they first had it, and nobody is told: number() knows in a
     * moment whether it's the same purchase, after a dispute, or a new one.
     */
    public function comeBack(Held $held): bool
    {
        $back = $this->db->transaction(function () use ($held): bool {
            if (Held::query()->whereKey($held->id)->whereNotNull('taken_at')->update(['taken_at' => null, 'seen' => true]) === 0) {
                return false; // somebody else just did
            }
            $this->place($held->user, $held);
            $this->note($held->badge, $held->user, 'bought', $held->level, null, null);

            return true;
        }, 3);
        Shelf::forgetCounts();

        return $back;
    }

    /** @param bool $back it came back just now: with another number it's a new one, with its own day, and they're told */
    public function number(int $badge, User $of, ?int $number, bool $back = false): void
    {
        $this->db->transaction(function () use ($badge, $of, $number, $back): void {
            $q = fn () => Held::query()->where('badge_id', $badge)->where('user_id', $of->id);
            $changed = $q()->where(fn ($q) => $number === null ? $q->whereNotNull('number') : $q->whereNull('number')->orWhere('number', '<>', $number))->update(['number' => $number]) > 0;
            if ($changed && $back && ($held = $q()->first()) !== null) {
                $held->forceFill(['since' => now(), 'seen' => false])->save();
                $this->tell($held, null);
            }
        }, 3);
    }

    /**
     * The rule won't give it to them again. They aren't told.
     *
     * @param  User|null  $by  empty: the money for what it came with went back
     */
    public function take(Held $held, ?string $why, ?User $by): void
    {
        $this->db->transaction(function () use ($held, $why, $by): void {
            if (Held::query()->now()->whereKey($held->id)->update(['taken_at' => now(), 'place' => null, 'seen' => true]) === 0) {
                return; // somebody else just did
            }
            $this->order($held->user, $this->placed($held->user)->modelKeys());
            $this->note($held->badge, $held->user, $by === null ? 'refunded' : 'taken', $held->level, $why, $by);
        }, 3);
        Shelf::forgetCounts();
    }

    /**
     * A course's badge back to somebody it was taken from: with the day they earned it, and one line in their bell. To nobody else, so it
     * stays true that whoever has it finished the course. The team's own are simply given again.
     *
     * @return bool false when there's nothing to give back
     */
    public function giveBack(Badge $badge, User $to, User $by): bool
    {
        $done = $badge->ofCourse() && $this->db->transaction(function () use ($badge, $to, $by): bool {
            if (Held::query()->where('badge_id', $badge->id)->where('user_id', $to->id)->whereNotNull('taken_at')->update(['taken_at' => null, 'seen' => true]) === 0) {
                return false;
            }
            $this->note($badge, $to, 'given', 0, null, $by);
            Shelf::inBell() && app(Tell::class)->members([$to->id], BadgeNews::KIND, about: $badge->id.':0');

            return true;
        }, 3);
        Shelf::forgetCounts();

        return $done;
    }

    /**
     * What stands beside somebody's name, first one first. With $chosen, it's their own choice from now on, "nothing" too.
     *
     * @param  list<int>  $ids  numbers of rows in forumwright_badges_held; only their own count
     */
    public function order(User $member, array $ids, bool $chosen = false): void
    {
        $rows = Held::query()->where('user_id', $member->id)->get(['id', 'place']);
        foreach ($rows as $row) {
            $at = array_search($row->id, array_values(array_unique($ids)), true);
            $place = $at === false || $at > 2 ? null : $at + 1;
            if ($row->place !== $place) {
                $row->forceFill(['place' => $place])->save();
            }
        }
        if ($chosen) {
            $this->remember($member, ['chose' => true]);
        }
    }

    public function hide(Held $held, bool $hide): void
    {
        $this->db->transaction(function () use ($held, $hide): void {
            Held::query()->now()->whereKey($held->id)->update(['hidden' => $hide] + ($hide ? ['place' => null] : [])); // its place as it is now, not as the page knew it
            $this->order($held->user, $this->placed($held->user)->modelKeys());
        }, 3);
        Shelf::forgetCounts();
    }

    /** @param array<string, bool> $what chose, moment */
    public function remember(User $member, array $what): void
    {
        $this->db->table('forumwright_badges_members')->upsert([['user_id' => $member->id] + $what], ['user_id'], array_keys($what));
    }

    /** @return Collection<int, Held> */
    public function placed(User $member): Collection
    {
        return Held::query()->now()->where('user_id', $member->id)->whereNotNull('place')->orderBy('place')->get();
    }

    private function note(Badge $badge, User $member, string $what, int $level, ?string $why, ?User $by): void
    {
        $this->db->table('forumwright_badges_history')->insert(['badge_id' => $badge->id, 'user_id' => $member->id, 'what' => $what, 'level' => $level, 'why' => $why, 'by_id' => $by?->id, 'created_at' => now()]);
    }
}
