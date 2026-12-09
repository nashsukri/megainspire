<?php

namespace App\Console\Commands;

use App\Modules\Catalogue\Support\DefaultDivisionImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Turns originals saved as public/images/divisions/{slug}.jpg|jpeg|png into the optimised WebP
 * sizes used by the division cards (see DefaultDivisionImage). Safe to re-run.
 */
#[Signature('images:division-defaults {--keep-originals : Keep the JPG/PNG originals after converting}')]
#[Description('Build the default division card photos (WebP, 3 sizes) from originals in public/images/divisions')]
class BuildDivisionDefaultImages extends Command
{
    public function handle(): int
    {
        $dir = public_path(DefaultDivisionImage::DIRECTORY);
        $originals = glob($dir.'/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE) ?: [];

        if ($originals === []) {
            $this->warn("No originals found. Save photos as {$dir}/<division-slug>.jpg (e.g. events.jpg) and run this again.");

            return self::SUCCESS;
        }

        foreach ($originals as $original) {
            $slug = strtolower(pathinfo($original, PATHINFO_FILENAME));
            $widths = DefaultDivisionImage::build($original, $slug);
            $this->info(sprintf('%s → %s', basename($original), implode(', ', array_map(fn ($w) => "{$slug}-{$w}w.webp", $widths))));

            if (! $this->option('keep-originals')) {
                unlink($original);
            }
        }

        return self::SUCCESS;
    }
}
