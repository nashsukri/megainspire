<?php

namespace App\Modules\Catalogue\Support;

use GdImage;
use RuntimeException;

/**
 * Built-in photos for the business-division cards, used until a photo is uploaded in InspireONE.
 * Files live in public/images/divisions/ as {slug}-480w.webp, -960w.webp and -1600w.webp; they are
 * built from a JPG/PNG original with `php artisan images:division-defaults` (originals are not committed).
 */
final class DefaultDivisionImage
{
    /** @var list<int> */
    public const WIDTHS = [480, 960, 1600];

    public const QUALITY = 80;

    public const DIRECTORY = 'images/divisions';

    public static function path(string $slug, int $width): string
    {
        return public_path(self::DIRECTORY.'/'.$slug.'-'.$width.'w.webp');
    }

    /** @return list<int> widths that exist for this division, smallest first */
    public static function widths(string $slug): array
    {
        return array_values(array_filter(self::WIDTHS, fn (int $w) => is_file(self::path($slug, $w))));
    }

    /** URL of the largest available default photo, or null when the division has none. */
    public static function url(string $slug): ?string
    {
        $widths = self::widths($slug);

        return $widths ? asset(self::DIRECTORY.'/'.$slug.'-'.end($widths).'w.webp') : null;
    }

    public static function srcset(string $slug): ?string
    {
        $parts = array_map(fn (int $w) => asset(self::DIRECTORY.'/'.$slug.'-'.$w.'w.webp').' '.$w.'w', self::widths($slug));

        return $parts ? implode(', ', $parts) : null;
    }

    /**
     * Writes the WebP sizes for $slug from a JPG/PNG/WebP original (cropped to 3:2, never upscaled).
     *
     * @return list<int> widths written
     */
    public static function build(string $original, string $slug): array
    {
        if (! preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException("Invalid division slug [{$slug}].");
        }

        $source = match (@exif_imagetype($original)) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($original),
            IMAGETYPE_PNG => @imagecreatefrompng($original),
            IMAGETYPE_WEBP => @imagecreatefromwebp($original),
            default => false,
        };
        if (! $source instanceof GdImage) {
            throw new RuntimeException("Not a JPG, PNG or WebP image: {$original}");
        }
        imagepalettetotruecolor($source);

        // Centre-crop to 3:2, the shape of the division cards.
        [$w, $h] = [imagesx($source), imagesy($source)];
        $cropW = min($w, (int) round($h * 3 / 2));
        $cropH = min($h, (int) round($cropW * 2 / 3));
        $x = intdiv($w - $cropW, 2);
        $y = intdiv($h - $cropH, 2);

        if (! is_dir(dirname(self::path($slug, 480)))) {
            mkdir(dirname(self::path($slug, 480)), 0755, true);
        }

        $written = [];
        foreach (self::WIDTHS as $target) {
            if ($target > $cropW && $written !== []) {
                continue; // never upscale (but always write at least the smallest size)
            }
            $targetW = min($target, $cropW);
            $targetH = (int) round($targetW * 2 / 3);
            $resized = imagecreatetruecolor($targetW, $targetH);
            imagecopyresampled($resized, $source, 0, 0, $x, $y, $targetW, $targetH, $cropW, $cropH);
            imagewebp($resized, self::path($slug, $target), self::QUALITY);
            imagedestroy($resized);
            $written[] = $target;
        }
        imagedestroy($source);

        return $written;
    }
}
