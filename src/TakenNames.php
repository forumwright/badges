<?php

namespace Forumwright\Badges;

use Forumwright\Models\Role;
use Normalizer;
use Spoofchecker;

/**
 * Names the badge of a course can't have, because people would take it for the team's: the roles here, the team's badges, and words such
 * as "Team" and "Staff". What counts is how a name looks. So "ТEAM" with a Russian T is taken as well, and "S t a f f", and "M0derators".
 */
final class TakenNames
{
    /** Taken on every site, whatever its roles are called. */
    private const TEAM = ['Team', 'Staff', 'Owner', 'Admin', 'Administrator', 'Moderator'];

    /** Beside a taken word they don't make it another name: "The official moderator". */
    private const SMALL = ['the', 'our', 'official', 'site', 'forum', 'community', 'badge'];

    /** Letters that can't be seen. */
    private const EMPTY = '\x{115F}\x{1160}\x{2800}\x{3164}\x{FFA0}';

    /** Signs people write instead of a letter. */
    private const SIGNS = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's'];

    /** @return string|null what's wrong with it, in a sentence; null when it's free */
    public static function wrong(string $name): ?string
    {
        $whole = self::letters($name);
        $words = array_filter(array_map(self::letters(...), preg_split('/[\s\p{Z}\p{P}]+/u', self::plain($name)) ?: []), fn (string $w) => $w !== '');
        $words = array_filter($words, fn (string $w) => ! self::among($w, self::SMALL));
        $role = Role::query()->orderBy('position')->pluck('name')->all();
        foreach (['role' => $role, 'team' => self::TEAM, 'badge' => Badge::query()->teams()->pluck('name')->all()] as $what => $taken) {
            foreach ($taken as $one) {
                if (self::same($whole, $one)) {
                    return __('badges::messages.course.name_'.$what, ['name' => $one]);
                }
            }
        }
        foreach ($words as $word) { // nothing but taken words: "Staff team", "The Moderators"
            if (! self::among($word, [...$role, ...self::TEAM])) {
                return null;
            }
        }
        $first = reset($words);
        foreach ($first === false ? [] : ['role' => $role, 'team' => self::TEAM] as $what => $taken) {
            foreach ($taken as $one) {
                if (self::same($first, $one)) {
                    return __('badges::messages.course.name_'.$what, ['name' => $one]);
                }
            }
        }

        return null;
    }

    /** What somebody typed, without what can't be seen: line breaks, and signs that turn the writing around. Null when nothing is left to see. */
    public static function clean(string $typed): ?string
    {
        $typed = (string) preg_replace(['/[\p{Cc}\p{Zl}\p{Zp}\x{200B}\x{2060}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]+/u', '/\s+/u'], ' ', $typed);

        return preg_match('/[^\s\p{Z}\p{C}\p{M}'.self::EMPTY.']/u', $typed) ? trim($typed) : null;
    }

    /** @param array<string> $taken */
    private static function among(string $word, array $taken): bool
    {
        foreach ($taken as $one) {
            if (self::same($word, $one)) {
                return true;
            }
        }

        return false;
    }

    /** Whether they look the same. In capitals too: a zero looks like an O, and a Greek tau like a T, only there. */
    private static function same(string $letters, string $name): bool
    {
        static $eye = new Spoofchecker;
        $name = self::letters($name);
        if ($letters === '' || $name === '') {
            return false;
        }
        foreach ([$name, $name.'s'] as $one) {
            if ($letters === $one || $eye->areConfusable($letters, $one) || $eye->areConfusable(mb_strtoupper($letters), mb_strtoupper($one))) {
                return true;
            }
        }

        return false;
    }

    /** Only its letters and numbers, small. */
    private static function letters(string $name): string
    {
        return mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+|['.self::EMPTY.']+/u', '', strtr(self::plain($name), self::SIGNS)));
    }

    /** Letters in circles, in squares, in bold or with accents: as the plain ones. */
    private static function plain(string $name): string
    {
        $name = (string) preg_replace_callback('/[\x{1F150}-\x{1F169}\x{1F170}-\x{1F189}\x{1F1E6}-\x{1F1FF}]/u', function (array $m): string {
            $at = (int) mb_ord($m[0]);

            return chr(65 + $at - match (true) {
                $at >= 0x1F1E6 => 0x1F1E6, $at >= 0x1F170 => 0x1F170, default => 0x1F150
            });
        }, $name);

        return (string) preg_replace('/\p{M}+/u', '', Normalizer::normalize($name, Normalizer::FORM_KD) ?: $name);
    }
}
