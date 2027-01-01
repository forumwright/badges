<?php

namespace Forumwright\Badges;

/**
 * Draws a badge: a shape, a rim, enamel in a color, a picture, and what its level adds. The same drawing as in the design
 * (design/badges.js). Nothing a person typed gets in here: shape and picture are names from art.php, the color is six digits.
 *
 * No see-through group (opacity on a <g>) and no filter on a part of it: Chrome on Android then draws pieces of the page in the wrong
 * place, with magenta patches. A filter over the whole drawing is fine; a course's badge, pale on a book that isn't, does without.
 *
 * The wreath of oak leaves and the plate with a number are put together only here, not in the design.
 */
final class Drawing
{
    /** Raise it when the drawing changes: every badge is then drawn again. */
    public const VERSION = 2;

    /** The badge colors the owner can pick with one click. Any other color works too. */
    public const COLORS = ['blue' => '#2b59c3', 'sky' => '#0b84c6', 'teal' => '#0c857c', 'green' => '#1c7f45', 'olive' => '#5f7413', 'amber' => '#c56a06',
        'orange' => '#d9480f', 'red' => '#cf2434', 'pink' => '#d0246f', 'plum' => '#8f2aa8', 'violet' => '#6a3bdc', 'ink' => '#33415c'];

    /** On its book a badge is this much smaller, and this much higher. */
    public const ON_BOOK = .9;

    public const RAISED = -11;

    /** Always gold, or its level's metal, and on leaves instead of a plate. Only the team's badges have it. */
    public const WREATH = 'oak';

    /** Where the plate with a number lies, and the most digits it has room for. */
    private const PLATE = 73;

    public const DIGITS = 4;

    /** Digits of our own, as strokes 9 wide between -17 and 17: how wide each is, and its line. */
    private const FIGURES = [[26, 'M0-12.5C5.5-12.5 8.5-8 8.5 0S5.5 12.5 0 12.5S-8.5 8-8.5 0S-5.5-12.5 0-12.5Z'], [17, 'M-6.5-8.5L2.5-13V17'], [25, 'M-8-6.5C-7.5-10.5-4.5-12.5-.5-12.5C4.5-12.5 7.5-9.5 7.5-5.5C7.5-1 3-1-8 12.5H9.5'],
        [25, 'M-7.5-12.5H6L-1-3.5C5-4 8-.5 8 4.200C8 9.5 4.5 12.5-.5 12.5C-4.5 12.5-7.5 10.5-8.5 7'], [28, 'M3.5-17L-8.5 7.5H11.5M5.5-2V17'], [25, 'M8-12.5H-5.5L-6.5-1.5C-4.5-3.5-2.5-4 0-4C5-4 8-.8 8 4C8 9.5 4.5 12.5-.5 12.5C-4.5 12.5-7.300 10.5-8.300 7'],
        [26, 'M5-16L-6.5 .5M0-4C5-4 8.200-.8 8.200 4.200S5 12.5 0 12.5S-8.200 9.300-8.200 4.200S-5-4 0-4Z'], [24, 'M-8.5-12.5H7L-3 17'], [26, 'M0-12.5C4-12.5 6.700-10.5 6.700-7S4-1.5 0-1.5S-6.700-3.5-6.700-7S-4-12.5 0-12.5ZM0-1.5C5-1.5 8.300 1 8.300 5.5S5 12.5 0 12.5S-8.300 10-8.300 5.5S-5-1.5 0-1.5Z'], [26, 'M-5 16L6.5-.5M0 4C-5 4-8.200 .8-8.200-4.200S-5-12.5 0-12.5S8.200-9.300 8.200-4.200S5 4 0 4Z']];

    /** light, middle, dark, edge */
    private const METALS = [1 => ['#ffd8ae', '#d88b4c', '#8a4517', '#5f2c0c'], 2 => ['#ffffff', '#bcc7d6', '#6f7c90', '#475266'], 3 => ['#fff6bf', '#f8c630', '#b27205', '#7a4a00']];

    /** @var array{shapes: array<string, string>, pictures: array<string, string>, shadows: array<string, string>, parts: array<string, string>}|null */
    private static ?array $art = null;

    /** @return array{shapes: array<string, string>, pictures: array<string, string>, shadows: array<string, string>, parts: array<string, string>} */
    public static function art(): array
    {
        return self::$art ??= require __DIR__.'/art.php';
    }

    /** A course's badge nobody has made yet: a place for it on the book. */
    public static function none(): string
    {
        $art = self::art();

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -100 200 200"><g transform="translate(0 '.self::RAISED.') scale(.97)"><path d="'.$art['shapes']['round'].'" fill="#fff" fill-opacity=".08" stroke="#fff" stroke-opacity=".75" stroke-width="3.5" stroke-dasharray="11 9" stroke-linecap="round"/><path d="M0-34V22M-28-6H28" stroke="#fff" stroke-width="9" stroke-linecap="round"/></g>'.$art['parts']['book'].'</svg>';
    }

    /**
     * @param  int  $level  0 none, 1 bronze, 2 silver, 3 gold
     * @param  bool  $small  for beside a name: a thicker rim, no small parts
     * @param  bool  $off  not earned yet: paler, in its own color
     * @param  string|null  $own  a picture of the owner's, as a data: address, instead of the drawn one
     * @param  bool  $course  one a course gives: always on an open book, so nobody takes it for one of the team's. It has no levels, and never stands beside a name. Not earned yet, an own picture has to come pale already: Files::pale()
     */
    public static function svg(string $shape, string $color, string $picture, int $level = 0, bool $small = false, bool $off = false, ?string $own = null, bool $course = false): string
    {
        if ($course) {
            $badge = self::svg($shape, $color, $picture, own: $own);
            [$defs, $rest] = explode('</defs>', $off ? self::paled($badge, $color) : $badge, 2);

            return $defs.'</defs><g transform="translate(0 '.self::RAISED.') scale('.self::ON_BOOK.')"'.($off ? ' fill="'.self::paledBlack($color).'"' : '').'>'.substr($rest, 0, -6).'</g>'.self::art()['parts']['book'].'</svg>'; // the book is never pale: it says what kind of badge this is
        }
        $art = self::art();
        $shape = isset($art['shapes'][$shape]) ? $shape : 'round';
        $picture = isset($art['pictures'][$picture]) ? $picture : 'star';
        $path = $art['shapes'][$shape];
        $base = self::known($color);
        $oak = $shape === self::WREATH;
        $m = self::METALS[$level] ?? ($oak ? self::METALS[3] : null) ?? [self::mix($base, '#ffffff', .82), self::mix($base, '#ffffff', .42), self::mix($base, '#000000', .18), self::mix($base, '#000000', .5)];
        $rich = $level > 1 && ! $small && ! $oak; // silver and gold lie on a plate
        $sprout = $oak && $own === null && $picture === 'acorn' ? '<g'.($small ? ' transform="translate(0 15) scale(1.14)"' : '').'>'.$art['parts']['sprout'].'</g>' : ''; // it grows over the rim
        $inner = $small ? .8 : .815;
        [$size, $fit] = self::sizes($shape, $level, $small);
        $night = fn (float $much) => self::mix($base, '#050914', $much);

        $defs = self::shine('m', [0 => $m[0], '.42' => $m[1], '.62' => $m[2], 1 => $m[1]]).self::shine('v', [0 => $m[2], '.5' => $m[1], 1 => $m[0]])
            .'<radialGradient id="e" cx=".34" cy=".22" r=".95"><stop offset="0" stop-color="'.self::mix($base, '#ffffff', .38).'"/><stop offset=".5" stop-color="'.$base.'"/><stop offset="1" stop-color="'.$night(.48).'"/></radialGradient>'
            .'<clipPath id="i"><path d="'.$path.'" transform="scale('.$inner.')"/></clipPath>'
            .($own === null ? '<g id="p">'.$art['pictures'][$picture].'</g>' : '')
            .($off ? self::pale($base) : '');
        $edge = 'stroke="'.$m[3].'" stroke-width="1.5"';
        $plate = match (true) {
            $oak && ! $small => '<g stroke-linejoin="round"><path d="'.$art['parts']['leaves'].'" transform="translate(0 2.5)" fill="'.$m[3].'" fill-opacity=".55"/><path d="'.$art['parts']['leaves'].'" fill="'.$m[1].'" stroke="'.$m[3].'" stroke-width="1.7"/><path d="'.$art['parts']['halves'].'" fill="'.$m[2].'" fill-opacity=".42"/><path d="'.$art['parts']['veins'].'" fill="none" stroke="'.$m[3].'" stroke-opacity=".75" stroke-width="1.5" stroke-linecap="round"/></g>',
            ! $rich => '',
            $level === 2 => '<path d="'.$art['parts']['scallop'].'" fill="url(#m)" '.$edge.'/><path d="'.$art['parts']['scallop'].'" transform="scale(.955)" fill="'.$m[2].'" fill-opacity=".45"/>',
            default => '<path d="'.$art['parts']['sunburst'].'" fill="url(#m)" '.$edge.'/><path d="'.$art['parts']['sunburst2'].'" fill="'.$m[2].'" fill-opacity=".55"/>',
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -100 200 200"><defs>'.$defs.'</defs><g'.($off ? ' filter="url(#o)"' : '').'>'.$plate
            .'<g transform="'.($sprout !== '' && $small ? 'translate(0 12) ' : '').'scale('.$size.')"><path d="'.$path.'" transform="translate(0 3)" fill="'.$m[3].'" fill-opacity=".55"/><path d="'.$path.'" fill="url(#m)" stroke="'.$m[3].'" stroke-width="'.($small ? 5 : 1.8).'"/>'
            .($small ? '' : '<path d="'.$path.'" transform="scale(.9)" fill="url(#v)"/>')
            .($rich || ($oak && ! $small) ? '<path d="'.$path.'" transform="scale(.905)" fill="none" stroke="'.$m[0].'" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="0 9.5"/>' : '')
            .'<path d="'.$path.'" transform="scale('.$inner.')" fill="url(#e)" stroke="'.$night(.55).'" stroke-width="'.($small ? 3 : 2).'"/>'
            .($sprout === '' ? '' : '</g>'.$sprout.'<g transform="'.($small ? 'translate(0 12) ' : '').'scale('.$size.')">')
            .($own === null
                ? ($small ? '' : '<g clip-path="url(#i)"><path d="'.$art['parts']['rays'].'" fill="#fff" fill-opacity=".075"/></g>')
                    .'<g transform="translate(0 '.($shape === 'star' ? 4 : ($oak ? -3 : 0)).') scale('.$fit.')">'.($small ? '' : '<g transform="translate(3 5)" fill-opacity=".3" stroke-opacity=".3">'.$art['shadows'][$picture].'</g>').'<use href="#p"/></g>'
                : '<g clip-path="url(#i)"><image href="'.$own.'" x="-70" y="-70" width="140" height="140" preserveAspectRatio="xMidYMid slice"/></g>')
            .($small ? '' : '<g clip-path="url(#i)"><path d="M-90-90H90V-52Q0-6-90-22Z" fill="#fff" fill-opacity=".13"/></g>')
            .'</g>'.($level > 0 && ! $small ? self::ribbon($level, $m, $edge) : '').'</g></svg>';
    }

    /** @return array{float, float} how big the frame is in the whole, and the picture in the frame */
    public static function sizes(string $shape, int $level, bool $small = false): array
    {
        if ($shape === self::WREATH) {
            return $small ? [1.02, 1.12] : [.85, .98];
        }
        $rich = $level > 1 && ! $small;

        return [$small ? 1.12 : ($rich ? ($shape === 'tile' ? .85 : .92) : 1.08), round(($small ? 1.17 : ($rich ? 1.02 : 1.04)) * (['star' => .78, 'diamond' => .88][$shape] ?? .94), 2)];
    }

    /**
     * Somebody's own number on a plate, to lie on their badge: the drawing itself is one file for everybody. Null when there's no number,
     * or no room for it: then it only stands in the words beside it.
     */
    public static function plate(?int $number, string $color): ?string
    {
        if ($number === null || $number < 1 || strlen((string) $number) > self::DIGITS) {
            return null;
        }
        $digits = array_map(fn (string $d): array => self::FIGURES[(int) $d], str_split((string) $number));
        $wide = array_sum(array_column($digits, 0)) + 1.5 * (count($digits) - 1);
        $x = -$wide / 2;
        $lines = '';
        foreach ($digits as [$w, $line]) {
            $lines .= '<path d="'.$line.'" transform="translate('.round($x + $w / 2, 2).' 0)"/>';
            $x += $w + 1.5;
        }
        $base = self::known($color);
        [$light, $gold, $dark, $edge] = self::METALS[3];
        $line = 'stroke="'.$edge.'" stroke-width="1.8" stroke-linejoin="round"';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -100 200 200" aria-hidden="true"><g transform="translate(0 '.self::PLATE.')">'
            .'<path d="M-82-10H-50V24H-82L-70 7ZM82-10H50V24H82L70 7Z" fill="'.self::mix($base, '#000000', .18).'" '.$line.'/><path d="M-60-10H-50V24H-60ZM60-10H50V24H60Z" fill="'.self::mix($base, '#000000', .55).'"/>'
            .'<rect x="-56" y="-24" width="112" height="48" rx="12" fill="'.$gold.'" '.$line.'/><path d="M-54-12A10 10 0 0 1-44-22H44A10 10 0 0 1 54-12V1H-54Z" fill="'.self::mix($gold, $light, .55).'"/>'
            .'<rect x="-51.5" y="-19.5" width="103" height="39" rx="8" fill="none" stroke="#fffbe0" stroke-width="1.7"/>'
            .'<g transform="scale('.round(min(1.02, 97 / $wide), 3).')" fill="none" stroke="#3d2300" stroke-width="9" stroke-linejoin="round">'.$lines.'</g></g></svg>';
    }

    /** The band across the bottom, with one star for each level. */
    private static function ribbon(int $level, array $m, string $edge): string
    {
        $w = 22 + $level * 17;
        $h = $w / 2;
        $stars = '';
        for ($i = 0; $i < $level; $i++) {
            $stars .= '<path d="'.self::art()['parts']['star'].'" transform="translate('.(($i - ($level - 1) / 2) * 17).' .6)" fill="'.$m[3].'"/>';
        }

        return '<g transform="translate(0 76)"><path d="M'.(-$h - 15).' -6H'.($h + 15).'L'.($h + 7).' 4L'.($h + 15).' 14H'.(-$h - 15).'L'.(-$h - 7).' 4Z" fill="'.$m[2].'" '.$edge.' stroke-linejoin="round"/>'
            .'<rect x="'.(-$h).'" y="-12" width="'.$w.'" height="24" rx="7" fill="url(#m)" '.$edge.'/>'.$stars.'</g>';
    }

    /** @param array<int|string, string> $stops */
    private static function shine(string $id, array $stops): string
    {
        $out = '<linearGradient id="'.$id.'" x1="0" y1="0" x2="1" y2="1">';
        foreach ($stops as $at => $color) {
            $out .= '<stop offset="'.$at.'" stop-color="'.$color.'"/>';
        }

        return $out.'</linearGradient>';
    }

    /** Dark becomes the badge's own color, light nearly white. */
    private static function pale(string $base): string
    {
        $rows = '';
        foreach (self::lift($base) as [$from, $d]) {
            $rows .= implode(' ', array_map(fn (float $n) => round($n, 3), [.3 * $d, .59 * $d, .11 * $d, 0, $from])).' ';
        }

        return '<filter id="o" color-interpolation-filters="sRGB" x="-5%" y="-5%" width="110%" height="110%"><feColorMatrix values="'.$rows.'0 0 0 1 0"/></filter>';
    }

    /** @return list<array{float, float}> red, green, blue: where the darkest begins, and how much brightness adds */
    private static function lift(string $base): array
    {
        [$from, $to] = [self::rgb(self::mix($base, '#ffffff', .22)), self::rgb(self::mix($base, '#ffffff', .93))];

        return array_map(fn (int $i): array => [$from[$i] / 255, ($to[$i] - $from[$i]) / 255 / .8], [0, 1, 2]);
    }

    /**
     * What the filter does, done to a color: pale() is a straight mix, so a drawing in pale colors looks like a pale drawing.
     *
     * @return \Closure(int, int, int): array{int, int, int}
     */
    public static function toPale(string $base): \Closure
    {
        $lift = self::lift(self::known($base));

        return fn (int $r, int $g, int $b): array => array_map(fn (array $l): int => (int) round(255 * max(0, min(1, $l[0] + $l[1] * (.3 * $r + .59 * $g + .11 * $b) / 255))), $lift);
    }

    private static function paled(string $svg, string $base): string
    {
        $pale = self::toPale($base);

        return (string) preg_replace_callback('/(?<=")#([0-9a-f]{6}|[0-9a-f]{3})(?=")/i', fn (array $m): string => sprintf('#%02x%02x%02x', ...$pale(...self::rgb('#'.(strlen($m[1]) === 3 ? preg_replace('/./', '$0$0', $m[1]) : $m[1])))), $svg);
    }

    /** The shadows name no color, and that's black. */
    private static function paledBlack(string $base): string
    {
        return sprintf('#%02x%02x%02x', ...self::toPale($base)(0, 0, 0));
    }

    private static function known(string $color): string
    {
        return preg_match('/^#[0-9a-f]{6}$/iD', $color) ? strtolower($color) : self::COLORS['blue'];
    }

    public static function mix(string $a, string $b, float $much): string
    {
        [$x, $y] = [self::rgb($a), self::rgb($b)];

        return sprintf('#%02x%02x%02x', ...array_map(fn (int $i) => (int) round($x[$i] + ($y[$i] - $x[$i]) * $much), [0, 1, 2]));
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }
}
