<?php

namespace Forumwright\Badges;

use Forumwright\Members\Gifts\Gift;
use Forumwright\Models\User;
use RuntimeException;

/**
 * "A badge", under what people get when they buy something. Whoever sells it gives it at the purchase, takes it back when the money goes
 * back, and tells its number. A badge people earn by themselves isn't offered: the rule would give it to others for nothing.
 */
final class BadgeGift extends Gift
{
    /** @var array<string, true> back a moment ago, until its number says whether it's the same purchase */
    private array $back = [];

    public function __construct(private readonly Hands $hands) {}

    public function key(): string
    {
        return 'badges:badge';
    }

    public function name(): string
    {
        return __('badges::messages.gift.name');
    }

    public function help(): string
    {
        return __('badges::messages.gift.help');
    }

    public function choices(User $by): array
    {
        return ! $by->can('badges.give') || ! Held::ready() ? [] : Badge::query()->teams()->where('enabled', true)->whereNull('rule')->orderBy('position')->orderBy('id')->limit(500)->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id): array => [(string) $id => $name])->all();
    }

    public function give(User $to, string $what, User $by): bool
    {
        $badge = Badge::query()->teams()->where('enabled', true)->find((int) $what) ?? throw new RuntimeException(__('badges::messages.gift.gone'));
        if (! $by->can('badges.give')) {
            throw new RuntimeException(__('badges::messages.gift.may_not'));
        }
        $had = Held::query()->where('badge_id', $badge->id)->where('user_id', $to->id)->first();
        if (self::numbers() && $had?->taken_at !== null && $had->bought && $had->number !== null) {
            $this->back["$badge->id:$to->id"] = true; // a dispute that was won, or bought again

            return $this->hands->comeBack($had);
        }

        return $this->hands->sell($badge, $to);
    }

    public function takeBack(User $from, string $what, ?User $by): void
    {
        $held = Held::query()->now()->where('badge_id', (int) $what)->where('user_id', $from->id)->first();
        $held === null ?: $this->hands->take($held, null, null);
    }

    public function number(User $of, string $what, ?int $number): void
    {
        $back = $this->back["$what:$of->id"] ?? false;
        unset($this->back["$what:$of->id"]);
        $this->hands->number((int) $what, $of, $number, $back);
    }

    /** Whether this Forumwright says which purchase it is. Before 0.1.2 it doesn't, and badges are sold without a number. */
    public static function numbers(): bool
    {
        return method_exists(Gift::class, 'number');
    }
}
