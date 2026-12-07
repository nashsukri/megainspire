<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Support\RichText;

/**
 * Sanitises staff-authored HTML columns on every save, whatever UI or import wrote them.
 * Models declare: protected array $richText = ['body'];
 * Translations of these fields are sanitised by HasTranslations::setTranslation().
 */
trait SanitizesRichText
{
    public static function bootSanitizesRichText(): void
    {
        static::saving(function ($model): void {
            foreach ($model->richTextAttributes() as $attribute) {
                if ($model->isDirty($attribute)) {
                    $model->setAttribute($attribute, RichText::sanitize($model->getAttribute($attribute)));
                }
            }
        });
    }

    /** @return list<string> */
    public function richTextAttributes(): array
    {
        return $this->richText ?? [];
    }
}
