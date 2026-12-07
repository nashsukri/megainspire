<?php

namespace App\Modules\Catalogue\Models;

use App\Modules\Core\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use HasTranslations;

    protected $fillable = ['business_division_id', 'slug', 'name', 'description', 'sort_order', 'is_active'];

    /** @var list<string> */
    protected array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(BusinessDivision::class, 'business_division_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
