<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Expenses\Concerns\PaidWith;
use App\Modules\Expenses\Concerns\PersonalOrCompany;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A personal expense (no company) or a company expense. Personal expenses are private to their
 * owner: nobody else can read them, whatever their role, and they never enter the audit log.
 */
#[UseFactory(ExpenseFactory::class)]
class Expense extends Model
{
    use HasFactory, PaidWith, PersonalOrCompany, SoftDeletes;

    public const RECEIPT_DISK = 'local';

    protected $fillable = [
        'company_id', 'spent_on', 'amount', 'category', 'merchant', 'payment_method',
        'paid_personally', 'notes', 'receipt_path', 'receipt_name',
    ];

    protected $attributes = ['currency' => 'MYR', 'paid_personally' => false, 'company_id' => null, 'reimbursed_on' => null, 'commitment_id' => null, 'commitment_month' => null, 'commitment_parts' => null, 'payment_source_id' => null];

    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'amount' => 'decimal:2',
            'category' => ExpenseCategory::class,
            'payment_method' => PaymentMethod::class,
            'paid_personally' => 'boolean',
            'reimbursed_on' => 'date',
            'commitment_month' => 'date',
        ];
    }

    /** The commitment this expense paid, if any. */
    public function commitment(): BelongsTo
    {
        return $this->belongsTo(Commitment::class);
    }

    /** The user's own expenses, plus all expenses of the companies they manage. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('expenses.user_id', $user->getKey())
            ->orWhereIn('expenses.company_id', Company::query()->forMember($user, CompanyRole::Manager)->select('companies.id')));
    }

    /** Paid by a person on behalf of a company, and not paid back yet. */
    public function scopeAwaitingReimbursement(Builder $query): void
    {
        $query->where('paid_personally', true)->whereNull('reimbursed_on');
    }

    public function isAwaitingReimbursement(): bool
    {
        return $this->paid_personally && $this->reimbursed_on === null;
    }

    public static function money(string|float|int|null $amount): string
    {
        return 'RM '.number_format((float) $amount, 2);
    }
}
