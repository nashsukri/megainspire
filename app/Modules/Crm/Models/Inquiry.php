<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasConsents;
use App\Modules\Core\Concerns\HasDocuments;
use App\Modules\Crm\Enums\BudgetRange;
use App\Modules\Crm\Enums\InquiryStatus;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[UseFactory(InquiryFactory::class)]
class Inquiry extends Model
{
    use Auditable, HasConsents, HasDocuments, HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_no', 'customer_id', 'organisation_id', 'business_division_id', 'service_id',
        'includes_digital_solutions', 'full_name', 'company_name', 'email', 'phone', 'event_name',
        'proposed_date', 'proposed_location', 'estimated_participants', 'budget_range',
        'additional_requirements', 'status', 'assigned_to', 'assigned_at', 'last_contacted_at',
        'closed_at', 'lost_reason', 'source', 'locale', 'ip_address', 'user_agent',
    ];

    /** @var list<string> */
    protected array $auditExclude = ['user_agent'];

    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'budget_range' => BudgetRange::class,
            'includes_digital_solutions' => 'boolean',
            'proposed_date' => 'date',
            'estimated_participants' => 'integer',
            'assigned_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(BusinessDivision::class, 'business_division_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InquiryActivity::class)->latest();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(InquiryStatusHistory::class)->latest('created_at');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, InquiryStatus::open()));
    }

    /** Record-level access: users without global access only see inquiries assigned to them. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->can('inquiries.view_any') ? $query : $query->where('assigned_to', $user->getKey());
    }

    /** Changes status and writes the history row atomically. */
    public function transitionTo(InquiryStatus $status, ?User $by = null, ?string $remarks = null): void
    {
        if ($this->status === $status) {
            return;
        }

        DB::transaction(function () use ($status, $by, $remarks): void {
            $from = $this->status;
            $this->status = $status;
            if ($status->isClosed()) {
                $this->closed_at = now();
            }
            if ($status === InquiryStatus::Contacted) {
                $this->last_contacted_at = now();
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

    public function assignTo(User $user, ?User $by = null): void
    {
        $this->forceFill(['assigned_to' => $user->getKey(), 'assigned_at' => now()])->save();

        if ($this->status === InquiryStatus::New) {
            $this->transitionTo(InquiryStatus::Assigned, $by, __('Assigned to :name', ['name' => $user->name]));
        }
    }
}
