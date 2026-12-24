<?php

namespace Forumwright\Badges;

/** What a badge can be earned with. The value is the column in forumwright_badges_members, but for the years: those are counted from the day somebody joined. */
enum Rule: string
{
    case Posts = 'posts';
    case Replies = 'replies';
    case Discussions = 'discussions';
    case Answers = 'answers';
    case Reactions = 'reactions';
    case Years = 'years';
    case Courses = 'courses';
    case Members = 'group_size';

    /** @return list<string> the ones that have a column */
    public static function columns(): array
    {
        return array_values(array_diff(array_column(self::cases(), 'value'), [self::Years->value]));
    }

    /** @return array{int, int, int} numbers to begin with, for bronze, silver and gold */
    public function usual(): array
    {
        return match ($this) {
            self::Posts => [1, 100, 1000],
            self::Replies => [25, 250, 1000],
            self::Discussions => [5, 25, 100],
            self::Answers => [1, 10, 50],
            self::Reactions => [50, 500, 5000],
            self::Years => [1, 3, 5],
            self::Courses => [1, 3, 10],
            self::Members => [10, 50, 250],
        };
    }
}
