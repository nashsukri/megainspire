<?php

namespace App\Console\Commands;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Services\ResponsiveImages;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioImage;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Backfills WebP size variants for images uploaded before variants existed (safe to re-run). */
#[Signature('images:variants')]
#[Description('Create responsive WebP variants for all public website images')]
class GenerateImageVariants extends Command
{
    public function handle(ResponsiveImages $images): int
    {
        $count = 0;
        foreach ([Banner::class, BusinessDivision::class, PortfolioProject::class, PortfolioImage::class, Event::class, MediaPost::class] as $model) {
            $query = $model::query();
            if (method_exists($model, 'bootSoftDeletes')) {
                $query->withTrashed();
            }
            $columns = (new $model)->responsiveImageColumns();

            $query->each(function ($record) use ($images, $columns, &$count): void {
                foreach ($columns as $column) {
                    if ($record->{$column} && $images->generate($record->{$column})) {
                        $count++;
                    }
                }
            });
        }

        $this->info("Variants created for {$count} image(s).");

        return self::SUCCESS;
    }
}
