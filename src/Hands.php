<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Forumwright\Notifications\Tell;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;

/** Giving a badge by hand and taking one back, and what a member chooses to show. Whoever calls this has checked the permission. */
final class Hands
{
    public function __construct(private readonly ConnectionInterface $db, private readonly Giver $giver) {}

    /** @return bool false when they have it already, at this level or a higher one */
    public function give(Badge $badge, User $to, int $level, ?string $words, User $by): bool
    {
        $given = $this->db->transaction(function () use ($badge, $to, $level, $words, $by): bool {
            $held = Held::query()->where('badge_id', $badge->id)->where('user_id', $to->id)->lockForUpdate()->first();
            if ($held !== null && $held->taken_at === null && $held->level >= $level) {
                return false;
            }
            $held ??= new Held(['badge_id' => $badge->id, 'user_id' => $to->id]);
            $held->forceFill(['level' => $level, 'since' => now(), 'given_by' => $by->id, 'words' => $words, 'taken_at' => null, 'seen' => false])->save();
            $this->db->table('forumwright_badges_members')->insertOrIgnore(['user_id' => $to->id]); // not counted yet
            $own = $this->db->table('forumwright_badges_members')->where('user_id', $to->id)->first(['chose', 'moment']);
            if (! $own->chose) {
                $this->order($to, [$held->id, ...$this->placed($to)->modelKeys()]);
            }
            $this->note($badge, $to, 'given', $level, $words, $by);
            if (class_exists(Tell::class) && class_exists(BadgeNews::class)) {
                app(Tell::class)->member($to->id, BadgeNews::KIND, about: $badge->id.':'.$level, by: $by);
            }
            if ($own->moment) {
                $this->giver->news([$to->id => 1]);
            }

            return true;
        });
        Shelf::forgetCounts();

        return $given;
    }

    /** The rule won't give it to them again. They aren't told. */
    public function take(Held $held, ?string $why, User $by): void
    {
        $this->db->transaction(function () use ($held, $why, $by): void {
            $held->forceFill(['taken_at' => now(), 'place' => null, 'seen' => true])->save();
            $this->order($held->user, $this->placed($held->user)->modelKeys());
            $this->note($held->badge, $held->user, 'taken', $held->level, $why, $by);
        });
        Shelf::forgetCounts();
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
            $held->forceFill(['hidden' => $hide, 'place' => $hide ? null : $held->place])->save();
            $this->order($held->user, $this->placed($held->user)->modelKeys());
        });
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

    private function note(Badge $badge, User $member, string $what, int $level, ?string $why, User $by): void
    {
        $this->db->table('forumwright_badges_history')->insert(['badge_id' => $badge->id, 'user_id' => $member->id, 'what' => $what, 'level' => $level, 'why' => $why, 'by_id' => $by->id, 'created_at' => now()]);
    }
}
