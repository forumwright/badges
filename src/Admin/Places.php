<?php

namespace Forumwright\Badges\Admin;

use Forumwright\Admin\Hero;
use Forumwright\Admin\Navigation;
use Forumwright\View\Icons;
use Illuminate\Contracts\Support\Htmlable;

/** What our pages in the admin share: who may open them, the band on top, and the way from one to the other. Each has an ICON. */
trait Places
{
    public static function canAccess(): bool
    {
        return auth()->user()?->can('badges.manage') ?? false;
    }

    public static function getNavigationIcon(): Htmlable
    {
        return self::sign(24);
    }

    private static function sign(int $size): Htmlable
    {
        return self::ICON === 'cog' ? Hero::icon('cog-6-tooth', $size) : Icons::svg(self::ICON, $size); // like the admin's own settings
    }

    /** Newer versions of Forumwright draw a row of buttons with an extension's pages. On an older one the page has links of its own. */
    public static function hasRow(): bool
    {
        return class_exists(Navigation::class);
    }

    /** The band's warm one, on all of them. */
    private function hero(string $title, string $line, ?array $chip = null, array $rings = []): Hero
    {
        return new Hero(area: 'money', icon: self::sign(28), title: $title, line: $line, chip: $chip, rings: $rings);
    }
}
