<?php

namespace App\Modules\Cms\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasPublishStatus;
use App\Modules\Core\Concerns\HasResponsiveImages;
use App\Modules\Core\Concerns\HasTranslations;
use App\Modules\Core\Concerns\SanitizesRichText;
use App\Modules\Core\Enums\PublishStatus;
use Database\Factories\MediaPostFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(MediaPostFactory::class)]
class MediaPost extends Model
{
    use Auditable, HasFactory, HasPublishStatus, HasResponsiveImages, HasTranslations, SanitizesRichText, SoftDeletes;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['cover_image_path'];

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body', 'cover_image_path', 'video_url',
        'status', 'published_at', 'author_id', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $translatable = ['title', 'excerpt', 'body'];

    /** @var list<string> */
    protected array $richText = ['body'];

    protected function casts(): array
    {
        return ['status' => PublishStatus::class, 'published_at' => 'datetime'];
    }

    /** Public listing order: newest first (unscheduled posts by creation date). */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByRaw('coalesce(published_at, created_at) desc')->orderByDesc('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
