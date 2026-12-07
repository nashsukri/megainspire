<?php

namespace App\Modules\Cms\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasResponsiveImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use Auditable, HasResponsiveImages;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['image_path', 'mobile_image_path'];

    protected $fillable = [
        'placement', 'title', 'subtitle', 'image_path', 'mobile_image_path',
        'cta_label', 'cta_url', 'starts_at', 'ends_at', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function scopeLive(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement)
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order');
    }
}
