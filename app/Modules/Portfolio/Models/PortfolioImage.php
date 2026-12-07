<?php

namespace App\Modules\Portfolio\Models;

use App\Modules\Core\Concerns\HasResponsiveImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioImage extends Model
{
    use HasResponsiveImages;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['path'];

    protected $fillable = ['portfolio_project_id', 'path', 'alt_text', 'caption', 'sort_order'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }
}
