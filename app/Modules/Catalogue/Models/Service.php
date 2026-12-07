<?php

namespace App\Modules\Catalogue\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasTranslations;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ServiceFactory::class)]
class Service extends Model
{
    use Auditable, HasFactory, HasTranslations;

    protected $fillable = [
        'business_division_id', 'service_category_id', 'slug', 'name', 'summary',
        'description', 'icon', 'sort_order', 'is_active', 'is_inquiry_selectable',
    ];

    /** @var list<string> */
    protected array $translatable = ['name', 'summary', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_inquiry_selectable' => 'boolean', 'sort_order' => 'integer'];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(BusinessDivision::class, 'business_division_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
