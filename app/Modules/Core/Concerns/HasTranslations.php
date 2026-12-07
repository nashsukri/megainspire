<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Cms\Models\CmsTranslation;
use App\Modules\Core\Support\RichText;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Field-level translations stored in cms_translations. Base columns hold the primary language (en);
 * other locales override per field and fall back to the base value.
 *
 * Models declare: protected array $translatable = ['title', 'body'];
 */
trait HasTranslations
{
    public function translations(): MorphMany
    {
        return $this->morphMany(CmsTranslation::class, 'translatable');
    }

    /** Stored translation only (no fallback) — used by admin forms. */
    public function storedTranslation(string $field, string $locale): ?string
    {
        $translations = $this->relationLoaded('translations') ? $this->translations : $this->translations()->get();

        return $translations->first(fn (CmsTranslation $t) => $t->locale === $locale && $t->field === $field)?->value;
    }

    public function translate(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $base = $this->getAttribute($field);

        if ($locale === config('app.fallback_locale', 'en') || ! in_array($field, $this->translatable ?? [], true)) {
            return $base;
        }

        $translations = $this->relationLoaded('translations') ? $this->translations : $this->translations()->get();
        $value = $translations->first(fn (CmsTranslation $t) => $t->locale === $locale && $t->field === $field)?->value;

        return filled($value) ? $value : $base;
    }

    public function setTranslation(string $field, string $locale, ?string $value): void
    {
        if (method_exists($this, 'richTextAttributes') && in_array($field, $this->richTextAttributes(), true)) {
            $value = RichText::sanitize($value);
        }

        if (blank($value)) {
            // Empty translation: remove it so the base language is used.
            $this->translations()->where(['locale' => $locale, 'field' => $field])->delete();
            $this->unsetRelation('translations');

            return;
        }

        $this->translations()->updateOrCreate(['locale' => $locale, 'field' => $field], ['value' => $value]);
        $this->unsetRelation('translations');
    }
}
