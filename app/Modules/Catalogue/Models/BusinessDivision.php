<?php

namespace App\Modules\Catalogue\Models;

use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasResponsiveImages;
use App\Modules\Core\Concerns\HasTranslations;
use Database\Factories\BusinessDivisionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(BusinessDivisionFactory::class)]
class BusinessDivision extends Model
{
    use Auditable, HasFactory, HasResponsiveImages, HasTranslations;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['image_path'];

    protected $fillable = [
        'slug', 'name', 'short_name', 'type', 'tagline', 'summary', 'description',
        'icon', 'image_path', 'sort_order', 'is_active', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $translatable = ['name', 'tagline', 'summary', 'description', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['type' => DivisionType::class, 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function serviceCategories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class)->orderBy('sort_order');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCore(Builder $query): Builder
    {
        return $query->where('type', DivisionType::Core->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
