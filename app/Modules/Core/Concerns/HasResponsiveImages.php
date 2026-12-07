<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Services\ResponsiveImages;

/**
 * Generates WebP size variants when an image attribute is set or replaced, and removes the
 * variants of a replaced image. Models list their public image columns in `protected array $responsiveImages`.
 */
trait HasResponsiveImages
{
    public static function bootHasResponsiveImages(): void
    {
        static::created(function (self $model): void {
            $images = app(ResponsiveImages::class);
            foreach ($model->responsiveImages as $attribute) {
                if ($path = $model->getAttribute($attribute)) {
                    $images->generate($path);
                }
            }
        });

        static::updated(function (self $model): void {
            $images = app(ResponsiveImages::class);
            foreach ($model->responsiveImages as $attribute) {
                if (! $model->wasChanged($attribute)) {
                    continue;
                }
                if ($old = $model->getOriginal($attribute)) {
                    $images->delete($old);
                }
                if ($new = $model->getAttribute($attribute)) {
                    $images->generate($new);
                }
            }
        });
    }

    /** @return list<string> */
    public function responsiveImageColumns(): array
    {
        return $this->responsiveImages;
    }
}
