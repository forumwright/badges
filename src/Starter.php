<?php

namespace Forumwright\Badges;

/** Twelve badges to begin with. Eight come by themselves, four are given by hand. */
final class Starter
{
    /** name in the language file => shape, color, picture, rule. The numbers are Rule::usual(). */
    public const BADGES = [
        'first' => ['round', '#2b59c3', 'hello', Rule::Posts],
        'company' => ['flower', '#d9480f', 'mug', Rule::Replies],
        'solver' => ['hexagon', '#6a3bdc', 'bulb', Rule::Answers],
        'loved' => ['round', '#d0246f', 'heart', Rule::Reactions],
        'roots' => ['shield', '#1c7f45', 'tree', Rule::Years],
        'graduate' => ['tile', '#33415c', 'cap', Rule::Courses],
        'host' => ['diamond', '#0c857c', 'lantern', Rule::Members],
        'spark' => ['sun', '#cf2434', 'match', Rule::Discussions],
        'start' => ['star', '#0b84c6', 'rocket', null],
        'thanks' => ['flower', '#8f2aa8', 'bouquet', null],
        'bug' => ['round', '#5f7413', 'ladybug', null],
        'story' => ['shield', '#c56a06', 'quill', null],
    ];

    /** Not saved: what one of them would be, in the language of whoever asks. */
    public static function make(string $key): Badge
    {
        [$shape, $color, $picture, $rule] = self::BADGES[$key];
        $numbers = $key === 'first' ? [1, null, null] : ($rule?->usual() ?? [null, null, null]);

        return new Badge([
            'name' => __("badges::starter.{$key}.name"), 'line' => __("badges::starter.{$key}.line"),
            'shape' => $shape, 'color' => $color, 'picture' => $picture, 'rule' => $rule, 'levels' => $rule !== null && $key !== 'first',
            'at1' => $numbers[0], 'at2' => $numbers[1], 'at3' => $numbers[2],
            'enabled' => true, 'position' => (int) array_search($key, array_keys(self::BADGES), true) + 1,
        ]);
    }

    /** @param list<string> $keys the ones the owner wants */
    public static function add(array $keys): void
    {
        foreach (array_intersect(array_keys(self::BADGES), $keys) as $key) {
            self::make($key)->save();
        }
    }
}
