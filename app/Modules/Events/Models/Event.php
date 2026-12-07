<?php

namespace App\Modules\Events\Models;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasPublishStatus;
use App\Modules\Core\Concerns\HasResponsiveImages;
use App\Modules\Core\Concerns\HasTranslations;
use App\Modules\Core\Concerns\SanitizesRichText;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Core\Services\ReferenceNumberGenerator;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Integrations\Bcl\BclLinkService;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(EventFactory::class)]
class Event extends Model
{
    use Auditable, HasFactory, HasPublishStatus, HasResponsiveImages, HasTranslations, SanitizesRichText, SoftDeletes;

    /** @var list<string> Public image columns that get WebP size variants. */
    protected array $responsiveImages = ['banner_path'];

    protected $fillable = [
        'event_code', 'business_division_id', 'title', 'slug', 'summary', 'description', 'starts_at', 'ends_at',
        'venue', 'city', 'state', 'organiser', 'banner_path', 'ticket_price_display', 'is_free', 'bcl_event_url',
        'registration_status', 'status', 'published_at', 'is_featured', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $translatable = ['title', 'summary', 'description'];

    /** @var list<string> */
    protected array $richText = ['description'];

    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'registration_status' => RegistrationStatus::class,
            'state' => MalaysianState::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'is_free' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Internal event ID (e.g. MI-EVT-2026-00001), independent of any BCL.my identifier.
        static::creating(function (self $event): void {
            if (blank($event->event_code)) {
                $event->event_code = app(ReferenceNumberGenerator::class)->nextEventReference();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(BusinessDivision::class, 'business_division_id');
    }

    public function bclLinks(): HasMany
    {
        return $this->hasMany(BclEventMapping::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->published()
            ->where(fn (Builder $q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->published()
            ->where('starts_at', '<', now())
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))
            ->orderByDesc('starts_at');
    }

    /** The validated external BCL registration URL, only while registration is open. */
    public function registrationUrl(): ?string
    {
        if ($this->registration_status !== RegistrationStatus::Open) {
            return null;
        }

        return app(BclLinkService::class)->eventLink($this, BclLinkType::Registration);
    }
}
