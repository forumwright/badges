<?php

namespace Forumwright\Badges;

/**
 * Draws a badge: a shape, a rim, enamel in a color, a picture, and what its level adds. The same drawing as in the design
 * (design/badges.js). Nothing a person typed gets in here: shape and picture are names from art.php, the color is six digits.
 */
final class Drawing
{
    /** Raise it when the drawing changes: every badge is then drawn again. */
    public const VERSION = 1;

    /** The badge colors the owner can pick with one click. Any other color works too. */
    public const COLORS = ['blue' => '#2b59c3', 'sky' => '#0b84c6', 'teal' => '#0c857c', 'green' => '#1c7f45', 'olive' => '#5f7413', 'amber' => '#c56a06',
        'orange' => '#d9480f', 'red' => '#cf2434', 'pink' => '#d0246f', 'plum' => '#8f2aa8', 'violet' => '#6a3bdc', 'ink' => '#33415c'];

    /** light, middle, dark, edge */
    private const METALS = [1 => ['#ffd8ae', '#d88b4c', '#8a4517', '#5f2c0c'], 2 => ['#ffffff', '#bcc7d6', '#6f7c90', '#475266'], 3 => ['#fff6bf', '#f8c630', '#b27205', '#7a4a00']];

    /** @var array{shapes: array<string, string>, pictures: array<string, string>, parts: array<string, string>}|null */
    private static ?array $art = null;

    /** @return array{shapes: array<string, string>, pictures: array<string, string>, parts: array<string, string>} */
    public static function art(): array
    {
        return self::$art ??= require __DIR__.'/art.php';
    }

    /**
     * @param  int  $level  0 none, 1 bronze, 2 silver, 3 gold
     * @param  bool  $small  for beside a name: a thicker rim, no small parts
     * @param  bool  $off  not earned yet: paler, in its own color
     * @param  string|null  $own  a picture of the owner's, as a data: address, instead of the drawn one
     */
    public static function svg(string $shape, string $color, string $picture, int $level = 0, bool $small = false, bool $off = false, ?string $own = null): string
    {
        $art = self::art();
        $shape = isset($art['shapes'][$shape]) ? $shape : 'round';
        $path = $art['shapes'][$shape];
        $base = preg_match('/^#[0-9a-f]{6}$/iD', $color) ? strtolower($color) : self::COLORS['blue'];
        $m = self::METALS[$level] ?? [self::mix($base, '#ffffff', .82), self::mix($base, '#ffffff', .42), self::mix($base, '#000000', .18), self::mix($base, '#000000', .5)];
        $rich = $level > 1 && ! $small; // silver and gold lie on a plate
        $inner = $small ? .8 : .815;
        [$size, $fit] = self::sizes($shape, $level, $small);
        $night = fn (float $much) => self::mix($base, '#050914', $much);

        $defs = self::shine('m', [0 => $m[0], '.42' => $m[1], '.62' => $m[2], 1 => $m[1]]).self::shine('v', [0 => $m[2], '.5' => $m[1], 1 => $m[0]])
            .'<radialGradient id="e" cx=".34" cy=".22" r=".95"><stop offset="0" stop-color="'.self::mix($base, '#ffffff', .38).'"/><stop offset=".5" stop-color="'.$base.'"/><stop offset="1" stop-color="'.$night(.48).'"/></radialGradient>'
            .'<clipPath id="i"><path d="'.$path.'" transform="scale('.$inner.')"/></clipPath>'
            .($own === null ? '<g id="p">'.($art['pictures'][$picture] ?? $art['pictures']['star']).'</g>' : '')
            .($small || $own !== null ? '' : '<filter id="k"><feColorMatrix values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 1 0"/></filter>')
            .($off ? self::pale($base) : '');
        $edge = 'stroke="'.$m[3].'" stroke-width="1.5"';
        $plate = match (true) {
            ! $rich => '',
            $level === 2 => '<path d="'.$art['parts']['scallop'].'" fill="url(#m)" '.$edge.'/><path d="'.$art['parts']['scallop'].'" transform="scale(.955)" fill="'.$m[2].'" fill-opacity=".45"/>',
            default => '<path d="'.$art['parts']['sunburst'].'" fill="url(#m)" '.$edge.'/><path d="'.$art['parts']['sunburst2'].'" fill="'.$m[2].'" fill-opacity=".55"/>',
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -100 200 200"><defs>'.$defs.'</defs><g'.($off ? ' filter="url(#o)"' : '').'>'.$plate
            .'<g transform="scale('.$size.')"><path d="'.$path.'" transform="translate(0 3)" fill="'.$m[3].'" fill-opacity=".55"/><path d="'.$path.'" fill="url(#m)" stroke="'.$m[3].'" stroke-width="'.($small ? 5 : 1.8).'"/>'
            .($small ? '' : '<path d="'.$path.'" transform="scale(.9)" fill="url(#v)"/>')
            .($rich ? '<path d="'.$path.'" transform="scale(.905)" fill="none" stroke="'.$m[0].'" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="0 9.5"/>' : '')
            .'<path d="'.$path.'" transform="scale('.$inner.')" fill="url(#e)" stroke="'.$night(.55).'" stroke-width="'.($small ? 3 : 2).'"/>'
            .($own === null
                ? ($small ? '' : '<g clip-path="url(#i)"><path d="'.$art['parts']['rays'].'" fill="#fff" fill-opacity=".075"/></g>')
                    .'<g transform="translate(0 '.($shape === 'star' ? 4 : 0).') scale('.$fit.')">'.($small ? '' : '<g transform="translate(3 5)" opacity=".3"><use href="#p" filter="url(#k)"/></g>').'<use href="#p"/></g>'
                : '<g clip-path="url(#i)"><image href="'.$own.'" x="-70" y="-70" width="140" height="140" preserveAspectRatio="xMidYMid slice"/></g>')
            .($small ? '' : '<g clip-path="url(#i)"><path d="M-90-90H90V-52Q0-6-90-22Z" fill="#fff" fill-opacity=".13"/></g>')
            .'</g>'.($level > 0 && ! $small ? self::ribbon($level, $m, $edge) : '').'</g></svg>';
    }

    /** @return array{float, float} how big the frame is in the whole, and the picture in the frame */
    public static function sizes(string $shape, int $level, bool $small = false): array
    {
        $rich = $level > 1 && ! $small;

        return [$small ? 1.12 : ($rich ? ($shape === 'tile' ? .85 : .92) : 1.08), round(($small ? 1.17 : ($rich ? 1.02 : 1.04)) * (['star' => .78, 'diamond' => .88][$shape] ?? .94), 2)];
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
        [$from, $to] = [self::rgb(self::mix($base, '#ffffff', .22)), self::rgb(self::mix($base, '#ffffff', .93))];
        $rows = '';
        for ($i = 0; $i < 3; $i++) {
            $d = ($to[$i] - $from[$i]) / 255 / .8;
            $rows .= implode(' ', array_map(fn (float $n) => round($n, 3), [.3 * $d, .59 * $d, .11 * $d, 0, $from[$i] / 255])).' ';
        }

        return '<filter id="o" color-interpolation-filters="sRGB" x="-5%" y="-5%" width="110%" height="110%"><feColorMatrix values="'.$rows.'0 0 0 1 0"/></filter>';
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
