<?php

namespace App\Modules\Cms\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasPublishStatus;
use App\Modules\Core\Concerns\HasTranslations;
use App\Modules\Core\Enums\PublishStatus;
use Database\Factories\CmsPageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(CmsPageFactory::class)]
class CmsPage extends Model
{
    use Auditable, HasFactory, HasPublishStatus, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug', 'title', 'excerpt', 'body', 'template', 'status', 'published_at', 'is_system',
        'seo_title', 'seo_description', 'og_image_path', 'created_by', 'updated_by',
    ];

    /** @var list<string> */
    protected array $translatable = ['title', 'excerpt', 'body', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['status' => PublishStatus::class, 'published_at' => 'datetime', 'is_system' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
