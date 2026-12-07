<?php

namespace App\Modules\Cms\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Editable homepage blocks. `key` identifies the Vue section component; `content` holds
 * structured items (cards, steps, CTA buttons) as JSON.
 */
class HomepageSection extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['key', 'title', 'subtitle', 'body', 'content', 'sort_order', 'is_active'];

    /** @var list<string> */
    protected array $translatable = ['title', 'subtitle', 'body', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Structured content in the requested locale (JSON translation overrides the base array). */
    public function localizedContent(?string $locale = null): array
    {
        $translated = $this->translate('content', $locale);

        if (is_string($translated)) {
            $decoded = json_decode($translated, true);

            return is_array($decoded) ? $decoded : ($this->content ?? []);
        }

        return $translated ?? [];
    }
}
