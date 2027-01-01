<?php

namespace Forumwright\Badges;

/**
 * A badge as a JPEG and a PNG, for emails: mail programs show no SVG, and GD, all that many hosts have, can't read one. It's put
 * together from the drawing's parts in resources/parts (made by tools/parts.mjs), in the badge's own color: each pixel of a part
 * says how much of that color it takes and what comes on top.
 */
final class MailPicture
{
    private const SIDE = 336;

    private const WIDE = [1140, 424];

    /** Without WebP in PHP's GD an email goes without a picture. */
    public static function able(): bool
    {
        return function_exists('imagecreatefromwebp') && function_exists('imagejpeg') && (gd_info()['WebP Support'] ?? false);
    }

    /** From edge to edge: the badge on a band in its color, twice as big as it's shown. */
    public static function wide(string $shape, string $color, string $picture, int $level, ?string $own = null, bool $course = false): string
    {
        [$w, $h] = self::WIDE;
        [$r, $g, $b] = $rgb = self::rgb($color);
        $to = fn (int $a, int $z, float $much): float => $a + ($z - $a) * $much;
        [$from, $till, $glow] = [[$to(8, $r, .3), $to(11, $g, .3), $to(22, $b, .3)], [$to(8, $r, .6), $to(11, $g, .6), $to(22, $b, .6)], array_map(fn (int $c) => $to(255, $c, .92), $rgb)];
        $little = imagecreatetruecolor($sw = intdiv($w, 4), $sh = intdiv($h, 4)); // it has no edges, so a small one made bigger is the same
        $long = $sw * .8660254 + $sh * .5;
        for ($y = 0; $y < $sh; $y++) {
            for ($x = 0; $x < $sw; $x++) {
                $t = (($x + .5 - $sw / 2) * .8660254 + ($y + .5 - $sh / 2) * .5) / $long + .5;
                $k = max(0., 1 - hypot(($x + .5 - $sw * .5) / ($sw * .6), ($y + .5 - $sh * .45) / ($sh * .9)));
                $c = 0;
                foreach ([0, 1, 2] as $i) {
                    $base = $from[$i] + ($till[$i] - $from[$i]) * $t;
                    $c = $c << 8 | (int) round($base + ($glow[$i] - $base) * $k);
                }
                imagesetpixel($little, $x, $y, $c);
            }
        }
        $band = imagescale($little, $w, $h, IMG_BILINEAR_FIXED);
        imagealphablending($band, true);
        imagecopy($band, self::whole($shape, $color, $picture, $level, $own, $course), intdiv($w - self::SIDE, 2), intdiv($h - self::SIDE, 2), 0, 0, self::SIDE, self::SIDE);
        imageinterlace($band, true);

        return self::bytes(fn () => imagejpeg($band, null, 90));
    }

    /** Beside a line of text, on nothing. */
    public static function small(string $shape, string $color, string $picture, int $level, ?string $own = null, bool $course = false, int $side = 112): string
    {
        $to = self::clear($side);
        imagecopyresampled($to, self::whole($shape, $color, $picture, $level, $own, $course), 0, 0, 0, 0, $side, $side, self::SIDE, self::SIDE);

        return self::bytes(fn () => imagepng($to, null, 9));
    }

    /** One a course gives stands on its book, as in Drawing::svg(). */
    private static function whole(string $shape, string $color, string $picture, int $level, ?string $own, bool $course): \GdImage
    {
        $badge = self::badge($shape, $color, $picture, $course ? 0 : $level, $own);
        if (! $course) {
            return $badge;
        }
        $to = self::clear(self::SIDE);
        $side = (int) round(self::SIDE * Drawing::ON_BOOK);
        $at = intdiv(self::SIDE - $side, 2);
        imagecopyresampled($to, $badge, $at, $at + (int) round(Drawing::RAISED * self::SIDE / 200), 0, 0, $side, $side, self::SIDE, self::SIDE);
        imagealphablending($to, true);
        imagecopy($to, self::part('book'), 0, 0, 0, 0, self::SIDE, self::SIDE);
        imagesavealpha($to, true);

        return $to;
    }

    private static function badge(string $shape, string $color, string $picture, int $level, ?string $own): \GdImage
    {
        $art = Drawing::art();
        [$shape, $picture] = [isset($art['shapes'][$shape]) ? $shape : 'round', isset($art['pictures'][$picture]) ? $picture : 'star'];
        [$r, $g, $b] = self::rgb($color);
        $under = self::part("under/{$shape}-{$level}");
        $much = self::part("much/{$shape}-{$level}");
        imagealphablending($under, false);
        for ($y = 0; $y < self::SIDE; $y++) {
            for ($x = 0; $x < self::SIDE; $x++) {
                $c = imagecolorat($under, $x, $y);
                $k = imagecolorat($much, $x, $y) & 255;
                if ($k > 0 && ($c >> 24 & 127) < 127) {
                    imagesetpixel($under, $x, $y, ($c & 0x7F000000) | min(255, ($c >> 16 & 255) + (int) round($k * $r / 255)) << 16
                        | min(255, ($c >> 8 & 255) + (int) round($k * $g / 255)) << 8 | min(255, ($c & 255) + (int) round($k * $b / 255)));
                }
            }
        }
        imagealphablending($under, true);
        [$size, $fit] = Drawing::sizes($shape, $level);
        $unit = self::SIDE / 200;
        if ($own === null) {
            if ($shape === Drawing::WREATH && $picture === 'acorn') {
                imagecopy($under, self::part('sprout'), 0, 0, 0, 0, self::SIDE, self::SIDE);
            }
            $side = (int) round(144 * $fit * $size * $unit);
            $at = intdiv(self::SIDE - $side, 2);
            imagecopyresampled($under, self::part('picture/'.$picture), $at, $at + (int) round((['star' => 4, Drawing::WREATH => -3][$shape] ?? 0) * $size * $unit), 0, 0, $side, $side, self::SIDE, self::SIDE);
        } else {
            imagecopy($under, self::inside($own, $shape, $size), 0, 0, 0, 0, self::SIDE, self::SIDE);
        }
        imagecopy($under, self::part("over/{$shape}-{$level}"), 0, 0, 0, 0, self::SIDE, self::SIDE);
        imagesavealpha($under, true);

        return $under;
    }

    /** The owner's picture, cut to the inside of the shape. */
    private static function inside(string $own, string $shape, float $size): \GdImage
    {
        [$to, $mask, $from, $cut] = [self::clear(self::SIDE), self::clear(self::SIDE), imagecreatefromstring($own), self::part('inside/'.$shape)];
        $side = (int) round(140 * $size * self::SIDE / 200);
        $at = intdiv(self::SIDE - $side, 2);
        imagecopyresampled($to, $from, $at, $at, 0, 0, $side, $side, imagesx($from), imagesy($from));
        $side = (int) round(self::SIDE * $size);
        $at = (int) round((self::SIDE - $side) / 2);
        imagecopyresampled($mask, $cut, $at, $at, 0, 0, $side, $side, self::SIDE, self::SIDE);
        for ($y = 0; $y < self::SIDE; $y++) {
            for ($x = 0; $x < self::SIDE; $x++) {
                $c = imagecolorat($to, $x, $y);
                $shown = (127 - ($c >> 24 & 127)) * (127 - (imagecolorat($mask, $x, $y) >> 24 & 127)) / 127;
                imagesetpixel($to, $x, $y, ($c & 0xFFFFFF) | (127 - (int) round($shown)) << 24);
            }
        }

        return $to;
    }

    private static function clear(int $side): \GdImage
    {
        $image = imagecreatetruecolor($side, $side);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, 127 << 24);

        return $image;
    }

    private static function part(string $name): \GdImage
    {
        $image = imagecreatefromwebp(dirname(__DIR__).'/resources/parts/'.$name.'.webp');
        if ($image === false) {
            throw new \RuntimeException("The part {$name} of a badge is missing.");
        }

        return $image;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $color): array
    {
        $hex = preg_match('/^#[0-9a-f]{6}$/iD', $color) ? substr($color, 1) : '2b59c3'; // look: the first of the badge colors

        return array_map(hexdec(...), str_split($hex, 2));
    }

    private static function bytes(\Closure $write): string
    {
        ob_start();
        $write();

        return (string) ob_get_clean();
    }
}
