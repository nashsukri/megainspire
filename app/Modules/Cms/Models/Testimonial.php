<?php

namespace App\Modules\Cms\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Only genuine, consented testimonials may be published (see scopeDisplayable). */
class Testimonial extends Model
{
    use Auditable;

    protected $fillable = [
        'author_name', 'author_title', 'organisation', 'quote', 'rating', 'avatar_path',
        'portfolio_project_id', 'consent_obtained', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['consent_obtained' => 'boolean', 'is_published' => 'boolean', 'rating' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    public function scopeDisplayable(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('consent_obtained', true)->orderBy('sort_order');
    }
}
