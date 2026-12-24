<?php

namespace Forumwright\Badges;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** A badge's pictures: small SVG files, made once when it's saved, so a page only links to them. */
final class Files
{
    private const FOLDER = 'forumwright-badges/';

    /** What the drawing is made of, in short: a new look gets new addresses, and no browser shows the old one. */
    public static function mark(Badge $badge): string
    {
        return substr(md5(implode('|', [Drawing::VERSION, $badge->shape, $badge->color, $badge->picture, $badge->own_picture, $badge->levels])), 0, 10);
    }

    public static function url(Badge $badge, int $level = 0, bool $small = false, bool $off = false): string
    {
        return Storage::disk('public')->url(self::FOLDER.$badge->id.'-'.$badge->drawn.'/'.self::name($badge->levels ? max(1, $level) : 0, $small, $off));
    }

    /** Draws it when its look changed, or when the files are gone (a site that moved without them). */
    public static function draw(Badge $badge, bool $look = false): void
    {
        $mark = self::mark($badge);
        $disk = Storage::disk('public');
        $folder = self::FOLDER.$badge->id.'-'.$mark;
        if ($badge->drawn === $mark && (! $look || $disk->exists($folder.'/'.self::name($badge->levels ? 1 : 0, false, false)))) {
            return;
        }
        $own = $badge->own_picture !== null && $disk->exists($badge->own_picture) ? (string) $disk->get($badge->own_picture) : null;
        [$big, $little] = $own === null ? [null, null] : [self::data($own), self::data(self::square($own, 72))];
        foreach ($badge->levels ? [1, 2, 3] : [0] as $level) {
            foreach ([false, true] as $small) {
                foreach ([false, true] as $off) {
                    $disk->put($folder.'/'.self::name($level, $small, $off), Drawing::svg($badge->shape, $badge->color, $badge->picture, $level, $small, $off, $small ? $little : $big));
                }
            }
        }
        $old = $badge->drawn;
        $badge->forceFill(['drawn' => $mark, 'flat' => ''])->save();
        if ($old !== '' && $old !== $mark) {
            $disk->deleteDirectory(self::FOLDER.$badge->id.'-'.$old);
        }
    }

    /** The pictures for emails, which show no SVG. The scheduled task makes them: they take a moment longer. */
    public static function drawMail(float $seconds = 5): void
    {
        $stop = microtime(true) + $seconds;
        $badges = class_exists(MailPicture::class) && MailPicture::able() ? Badge::query()->where('drawn', '<>', '')->whereColumn('flat', '<>', 'drawn')->orderBy('id')->get() : [];
        foreach ($badges as $badge) {
            $disk = Storage::disk('public');
            $own = $badge->own_picture !== null && $disk->exists($badge->own_picture) ? (string) $disk->get($badge->own_picture) : null;
            foreach ($badge->levels ? [1, 2, 3] : [0] as $level) {
                $to = self::FOLDER.$badge->id.'-'.$badge->drawn.'/'.$level.'-mail';
                $disk->put($to.'.jpg', MailPicture::wide($badge->shape, $badge->color, $badge->picture, $level, $own));
                $disk->put($to.'.png', MailPicture::small($badge->shape, $badge->color, $badge->picture, $level, $own));
            }
            Badge::query()->whereKey($badge->id)->where('drawn', $badge->drawn)->update(['flat' => $badge->drawn]);
            if (microtime(true) > $stop) {
                return; // the rest in a minute
            }
        }
    }

    /** @return string|null the wide one for the top of an email, or the small one; null until they're made */
    public static function mail(Badge $badge, int $level, bool $wide): ?string
    {
        return $badge->drawn === '' || $badge->flat !== $badge->drawn ? null
            : Storage::disk('public')->url(self::FOLDER.$badge->id.'-'.$badge->drawn.'/'.($badge->levels ? max(1, $level) : 0).'-mail.'.($wide ? 'jpg' : 'png'));
    }

    public static function remove(Badge $badge): void
    {
        Storage::disk('public')->deleteDirectory(self::FOLDER.$badge->id.'-'.$badge->drawn);
        self::removeOwn($badge->own_picture);
    }

    public static function removeOwn(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::FOLDER.'own/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** An owner's picture, read and written again as a square WebP: whatever else was in the file stays behind. Never an SVG. */
    public static function keep(UploadedFile $file): string
    {
        $path = self::FOLDER.'own/'.Str::random(24).'.webp';
        Storage::disk('public')->put($path, self::square((string) file_get_contents($file->getRealPath()), 280));

        return $path;
    }

    private static function name(int $level, bool $small, bool $off): string
    {
        return $level.($small ? 's' : '').($off ? '-off' : '').'.svg';
    }

    private static function data(string $webp): string
    {
        return 'data:image/webp;base64,'.base64_encode($webp);
    }

    /** The middle of a picture, as a square WebP. */
    public static function square(string $raw, int $side): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages(['own' => __('badges::messages.own_no_gd')]);
        }
        $info = @getimagesizefromstring($raw);
        $right = $info !== false && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) && $info[0] * $info[1] <= 25_000_000;
        $from = $right ? @imagecreatefromstring($raw) : false;
        if ($from === false) {
            throw ValidationException::withMessages(['own' => __('badges::messages.own_wrong')]);
        }
        $edge = min($info[0], $info[1]);
        $to = imagecreatetruecolor($side, $side);
        imagealphablending($to, false);
        imagesavealpha($to, true);
        imagecopyresampled($to, $from, 0, 0, intdiv($info[0] - $edge, 2), intdiv($info[1] - $edge, 2), $side, $side, $edge, $edge);
        ob_start();
        imagewebp($to, null, 88);

        return (string) ob_get_clean();
    }
}
