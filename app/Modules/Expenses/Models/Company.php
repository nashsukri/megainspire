<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Expenses\Enums\CompanyRole;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A company whose expenses are tracked (not a client: those are Crm organisations). */
#[UseFactory(CompanyFactory::class)]
class Company extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['name', 'registration_no', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** Companies the user belongs to, optionally only in one role. */
    public function scopeForMember(Builder $query, User $user, ?CompanyRole $role = null): void
    {
        $query->whereHas('members', fn (Builder $members) => $members
            ->whereKey($user->getKey())
            ->when($role, fn (Builder $m) => $m->where('company_user.role', $role->value)));
    }

    public function roleOf(User $user): ?CompanyRole
    {
        return CompanyRole::tryFrom((string) $this->members->find($user->getKey())?->pivot->role);
    }

    public function isManagedBy(User $user): bool
    {
        return $this->roleOf($user) === CompanyRole::Manager;
    }
}
