<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasConsents;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Enums\ApplicantType;
use App\Modules\Partners\Enums\PartnerStatus;
use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[UseFactory(PartnerFactory::class)]
class Partner extends Model
{
    use Auditable, HasConsents, HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no', 'user_id', 'applicant_type', 'name', 'ssm_registration_no', 'contact_person',
        'email', 'phone', 'address', 'state', 'district', 'postcode', 'coverage_areas', 'company_profile',
        'website', 'locale', 'status', 'public_listing_consent', 'is_publicly_listed', 'reviewed_by', 'reviewed_at',
        'approved_at', 'rejection_reason', 'internal_notes', 'ip_address', 'user_agent',
    ];

    /** @var list<string> */
    protected array $auditExclude = ['user_agent'];

    protected function casts(): array
    {
        return [
            'applicant_type' => ApplicantType::class,
            'status' => PartnerStatus::class,
            'state' => MalaysianState::class,
            'coverage_areas' => 'array',
            'public_listing_consent' => 'boolean',
            'is_publicly_listed' => 'boolean',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PartnerCategory::class, 'partner_services')->withPivot('description')->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerDocument::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(PartnerStatusHistory::class)->latest('created_at');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Future partner-portal login. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Public display requires approval AND the partner's explicit listing consent. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', PartnerStatus::Approved->value)
            ->where('public_listing_consent', true)
            ->where('is_publicly_listed', true);
    }

    public function transitionTo(PartnerStatus $status, ?User $by = null, ?string $remarks = null): void
    {
        if ($this->status === $status) {
            return;
        }

        DB::transaction(function () use ($status, $by, $remarks): void {
            $from = $this->status;
            $this->status = $status;
            $this->reviewed_by = $by?->getKey();
            $this->reviewed_at = now();

            if ($status === PartnerStatus::Approved) {
                $this->approved_at = now();
            } else {
                $this->is_publicly_listed = false;
            }

            if ($status === PartnerStatus::Rejected) {
                $this->rejection_reason = $remarks;
            }

            $this->save();

            $this->statusHistory()->create([
                'from_status' => $from?->value,
                'to_status' => $status->value,
                'changed_by' => $by?->getKey(),
                'remarks' => $remarks,
            ]);
        });
    }
}
