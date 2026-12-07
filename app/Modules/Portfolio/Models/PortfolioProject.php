<?php

namespace App\Modules\Portfolio\Models;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasPublishStatus;
use App\Modules\Core\Concerns\HasResponsiveImages;
use App\Modules\Core\Concerns\HasTranslations;
use App\Modules\Core\Concerns\SanitizesRichText;
use App\Modules\Core\Enums\PublishStatus;
use Database\Factories\PortfolioProjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(PortfolioProjectFactory::class)]
class PortfolioProject extends Model
{
    use Auditable, HasFactory, HasPublishStatus, HasResponsiveImages, HasTranslations, SanitizesRichText, SoftDeletes;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['cover_image_path'];

    protected $fillable = [
        'business_division_id', 'title', 'slug', 'category', 'client_display_name', 'event_date', 'location',
        'summary', 'description', 'services_provided', 'cover_image_path', 'is_featured', 'status',
        'published_at', 'sort_order', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $translatable = ['title', 'summary', 'description'];

    /** @var list<string> */
    protected array $richText = ['description'];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'event_date' => 'date',
            'published_at' => 'datetime',
            'services_provided' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(BusinessDivision::class, 'business_division_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('sort_order');
    }

    /** Published AND has real content: a summary or description is required for public display. */
    public function scopeDisplayable(Builder $query): Builder
    {
        return $query->published()
            ->where(fn (Builder $q) => $q->whereNotNull('summary')->where('summary', '!=', '')
                ->orWhere(fn (Builder $q) => $q->whereNotNull('description')->where('description', '!=', '')));
    }
}
