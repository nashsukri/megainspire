<?php

namespace App\Modules\Core\Services;

use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Resized WebP copies of public website images (GD, no external service), used for srcset.
 * portfolio/abc.jpg → portfolio/variants/abc-480w.webp, -960w, -1600w (only widths smaller than
 * the original are created). Confidential files never pass through here: public disk only.
 */
class ResponsiveImages
{
    /** @var list<int> */
    public const WIDTHS = [480, 960, 1600];

    public const QUALITY = 80;

    /** Larger sources are skipped to protect memory (≈ 40 megapixels). */
    public const MAX_PIXELS = 40_000_000;

    public function __construct(protected string $disk = 'public') {}

    public function variantPath(string $path, int $width): string
    {
        $info = pathinfo($path);
        $dir = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return $dir.'variants/'.$info['filename'].'-'.$width.'w.webp';
    }

    /** Creates the variants for $path; returns the widths written. Never throws. */
    public function generate(string $path): array
    {
        $storage = Storage::disk($this->disk);
        if (! $this->isLocalImage($path) || ! $storage->exists($path)) {
            return [];
        }

        try {
            $absolute = $storage->path($path);
            [$width, $height] = getimagesize($absolute) ?: [0, 0];
            if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
                return [];
            }

            $source = $this->load($absolute);
            if (! $source) {
                return [];
            }

            $written = [];
            foreach (self::WIDTHS as $target) {
                if ($target >= $width) {
                    continue;
                }
                $resized = $this->resize($source, $width, $height, $target);
                if (! $resized) {
                    continue;
                }
                ob_start();
                imagewebp($resized, null, self::QUALITY);
                $storage->put($this->variantPath($path, $target), (string) ob_get_clean(), 'public');
                imagedestroy($resized);
                $written[] = $target;
            }
            imagedestroy($source);
            Cache::forget($this->cacheKey($path));

            return $written;
        } catch (Throwable $e) {
            Log::warning('Responsive image variants failed', ['path' => $path, 'error' => $e->getMessage()]);

            return [];
        }
    }

    public function delete(string $path): void
    {
        if (! $this->isLocalImage($path)) {
            return;
        }

        Storage::disk($this->disk)->delete(array_map(fn (int $w) => $this->variantPath($path, $w), self::WIDTHS));
        Cache::forget($this->cacheKey($path));
    }

    /** "url 480w, url 960w, original 1200w" — null when no variants exist (use the original only). */
    public function srcset(?string $path): ?string
    {
        if (! $path || ! $this->isLocalImage($path)) {
            return null;
        }

        return Cache::rememberForever($this->cacheKey($path), function () use ($path): string {
            $storage = Storage::disk($this->disk);
            $candidates = [];
            foreach (self::WIDTHS as $w) {
                if ($storage->exists($variant = $this->variantPath($path, $w))) {
                    $candidates[] = $storage->url($variant).' '.$w.'w';
                }
            }
            if ($candidates && $storage->exists($path) && ($size = @getimagesize($storage->path($path)))) {
                $candidates[] = $storage->url($path).' '.$size[0].'w';
            }

            return implode(', ', $candidates);
        }) ?: null;
    }

    /**
     * High-quality downscale that works with every GD build. (imagescale() with IMG_BICUBIC returns false
     * with the system libgd that e.g. Homebrew's PHP uses; imagecopyresampled() is supported everywhere.)
     */
    protected function resize(GdImage $source, int $width, int $height, int $target): ?GdImage
    {
        $resized = imagecreatetruecolor($target, max(1, (int) round($height * $target / $width)));
        if (! $resized) {
            return null;
        }

        // Keep transparency from PNG/WebP sources.
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));

        if (! imagecopyresampled($resized, $source, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height)) {
            imagedestroy($resized);

            return null;
        }

        return $resized;
    }

    protected function cacheKey(string $path): string
    {
        return 'img.srcset.'.md5($path);
    }

    protected function isLocalImage(string $path): bool
    {
        return ! str_contains($path, '://')
            && ! str_contains($path, '/variants/')
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    protected function load(string $absolute): ?GdImage
    {
        $image = match (exif_imagetype($absolute)) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($absolute),
            IMAGETYPE_PNG => @imagecreatefrompng($absolute),
            IMAGETYPE_WEBP => @imagecreatefromwebp($absolute),
            default => false,
        };
        if (! $image) {
            return null;
        }

        // Respect camera orientation so portrait photos are not shown sideways.
        if (function_exists('exif_read_data') && exif_imagetype($absolute) === IMAGETYPE_JPEG) {
            $orientation = (int) (@exif_read_data($absolute)['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };
            if ($rotated) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }
}
