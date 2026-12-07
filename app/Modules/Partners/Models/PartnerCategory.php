<?php

namespace App\Modules\Partners\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PartnerCategory extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['slug', 'name', 'description', 'sort_order', 'is_active'];

    /** @var list<string> */
    protected array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'partner_services')->withPivot('description')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
