<?php

namespace Forumwright\Badges;

use Forumwright\Members\Pictures;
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
        return substr(md5(implode('|', [Drawing::VERSION, $badge->shape, $badge->color, $badge->picture, $badge->own_picture, $badge->levels, ...($badge->ofCourse() ? ['on a book'] : [])])), 0, 10);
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
        $course = $badge->ofCourse();
        [$big, $little] = $own === null ? [null, null] : [self::data($own), self::data($course ? self::pale($own, $badge->color) : self::square($own, 72))];
        foreach ($badge->levels ? [1, 2, 3] : [0] as $level) {
            foreach ([false, true] as $small) {
                foreach ([false, true] as $off) {
                    $disk->put($folder.'/'.self::name($level, $small, $off), Drawing::svg($badge->shape, $badge->color, $badge->picture, $level, $small, $off, ($course ? $off : $small) ? $little : $big, $course));
                }
            }
        }
        $old = $badge->drawn;
        $badge->forceFill(['drawn' => $mark, 'flat' => ''])->save();
        if ($old !== '' && $old !== $mark) {
            self::tidy(self::FOLDER.$badge->id.'-'.$old);
        }
    }

    /** An old look: no page shows its drawings any more, but emails that are out show their two pictures from here. Those stay as long as the badge. */
    private static function tidy(string $folder): void
    {
        $disk = Storage::disk('public');
        [$mail, $drawings] = collect($disk->files($folder))->partition(fn (string $file): bool => str_contains(basename($file), '-mail.'));
        $mail->isEmpty() ? $disk->deleteDirectory($folder) : $disk->delete($drawings->all());
    }

    /**
     * What the scheduled task sees to: badges an update draws in another way, and the pictures for emails, which show no SVG and take a
     * moment longer.
     */
    public static function renew(float $seconds = 5): void
    {
        $stop = microtime(true) + $seconds;
        $able = Shelf::inBell() && MailPicture::able(); // without emails about badges nobody sees them
        foreach (Badge::query()->where('drawn', '<>', '')->withExists('course')->orderBy('id')->get() as $badge) {
            if ($badge->drawn !== self::mark($badge)) {
                self::draw($badge->refresh()); // it may have been changed just now
            }
            if ($able && $badge->flat !== $badge->drawn) {
                self::drawMail($badge);
            }
            if (microtime(true) > $stop) {
                return; // the rest in a minute
            }
        }
    }

    private static function drawMail(Badge $badge): void
    {
        $disk = Storage::disk('public');
        $own = $badge->own_picture !== null && $disk->exists($badge->own_picture) ? (string) $disk->get($badge->own_picture) : null;
        foreach ($badge->levels ? [1, 2, 3] : [0] as $level) {
            $to = self::FOLDER.$badge->id.'-'.$badge->drawn.'/'.$level.'-mail';
            $disk->put($to.'.jpg', MailPicture::wide($badge->shape, $badge->color, $badge->picture, $level, $own, $badge->ofCourse()));
            $disk->put($to.'.png', MailPicture::small($badge->shape, $badge->color, $badge->picture, $level, $own, $badge->ofCourse()));
        }
        Badge::query()->whereKey($badge->id)->where('drawn', $badge->drawn)->update(['flat' => $badge->drawn]);
    }

    /** @return string|null the wide one for the top of an email, or the small one; null until they're made */
    public static function mail(Badge $badge, int $level, bool $wide): ?string
    {
        return $badge->drawn === '' || $badge->flat !== $badge->drawn ? null
            : Storage::disk('public')->url(self::FOLDER.$badge->id.'-'.$badge->drawn.'/'.($badge->levels ? max(1, $level) : 0).'-mail.'.($wide ? 'jpg' : 'png'));
    }

    /** A badge that's deleted: everything it ever looked like, and its picture. */
    public static function remove(Badge $badge): void
    {
        $disk = Storage::disk('public');
        foreach ($disk->directories(rtrim(self::FOLDER, '/')) as $folder) {
            str_starts_with(basename($folder), $badge->id.'-') && $disk->deleteDirectory($folder);
        }
        self::removeOwn($badge->own_picture);
    }

    public static function removeOwn(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::FOLDER.'own/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** An own picture, read and written again as a square WebP: whatever else was in the file stays behind. Never an SVG. */
    public static function keep(UploadedFile $file): string
    {
        return self::keepRaw((string) file_get_contents($file->getRealPath()));
    }

    private static function keepRaw(string $raw): string
    {
        $path = self::FOLDER.'own/'.Str::random(24).'.webp';
        Storage::disk('public')->put($path, self::square($raw, 280));

        return $path;
    }

    // ---- a picture somebody is trying out: small already, and where nobody else gets it, until they save ---------------------------

    /** @return string its name */
    public static function tryOut(UploadedFile $file): string
    {
        $name = now()->getTimestamp().'-'.Str::random(24).'.webp';
        Storage::disk('local')->put(self::FOLDER.'tried/'.$name, self::square((string) file_get_contents($file->getRealPath()), 280));

        return $name;
    }

    /** @return string|null the picture; null when it's gone, a day later */
    public static function tried(string $name): ?string
    {
        return Storage::disk('local')->get(self::FOLDER.'tried/'.$name);
    }

    /** @return string|null where it is now that it's saved */
    public static function keepTried(string $name): ?string
    {
        $raw = self::tried($name);
        $path = $raw === null ? null : self::keepRaw($raw);
        self::forgetTried($name);

        return $path;
    }

    public static function forgetTried(string $name): void
    {
        Storage::disk('local')->delete(self::FOLDER.'tried/'.$name);
    }

    /** The ones nobody saved, after a day. */
    public static function sweep(): void
    {
        $disk = Storage::disk('local');
        $disk->delete(array_values(array_filter($disk->files(self::FOLDER.'tried'), fn (string $file): bool => (int) basename($file) < now()->subDay()->getTimestamp())));
    }

    private static function name(int $level, bool $small, bool $off): string
    {
        return $level.($small ? 's' : '').($off ? '-off' : '').'.svg';
    }

    private static function data(string $webp): string
    {
        return 'data:image/webp;base64,'.base64_encode($webp);
    }

    /** An own picture as it is while a course's badge isn't earned yet. */
    public static function pale(string $webp, string $color): string
    {
        $image = imagecreatefromstring($webp);
        $pale = Drawing::toPale($color);
        [$w, $h] = [imagesx($image), imagesy($image)];
        imagealphablending($image, false);
        imagesavealpha($image, true);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($image, $x, $y);
                [$r, $g, $b] = $pale($c >> 16 & 255, $c >> 8 & 255, $c & 255);
                imagesetpixel($image, $x, $y, ($c & 0x7F000000) | $r << 16 | $g << 8 | $b);
            }
        }
        ob_start();
        imagewebp($image, null, 88);

        return (string) ob_get_clean();
    }

    /** How far a photo has to be turned: phones don't turn it, they write down how they were held. */
    private static function turned(string $raw): int
    {
        if (! function_exists('exif_read_data') || ($file = fopen('php://temp', 'r+')) === false) {
            return 0;
        }
        fwrite($file, $raw);
        rewind($file);
        $about = @exif_read_data($file);
        fclose($file);

        return [3 => 180, 6 => -90, 8 => 90][(int) ($about['Orientation'] ?? 1)] ?? 0;
    }

    /** The middle of a picture, as a square WebP. */
    public static function square(string $raw, int $side): string
    {
        if (! function_exists('imagewebp')) {
            throw ValidationException::withMessages(['own' => __('badges::messages.own_no_gd')]);
        }
        $info = @getimagesizefromstring($raw);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 25_000_000) {
            throw ValidationException::withMessages(['own' => __('badges::messages.own_wrong')]);
        }
        $from = Pictures::open($raw, 'own'); // asks first whether there's memory for it: PHP would end there without a word
        $edge = min($info[0], $info[1]);
        $to = imagecreatetruecolor($side, $side);
        imagealphablending($to, false);
        imagesavealpha($to, true);
        imagecopyresampled($to, $from, 0, 0, intdiv($info[0] - $edge, 2), intdiv($info[1] - $edge, 2), $side, $side, $edge, $edge);
        $turn = $info[2] === IMAGETYPE_JPEG ? self::turned($raw) : 0;
        if ($turn !== 0) {
            $to = imagerotate($to, $turn, 0) ?: $to; // the small one: its middle stays the middle
            imagesavealpha($to, true);
        }
        ob_start();
        imagewebp($to, null, 88);

        return (string) ob_get_clean();
    }
}
