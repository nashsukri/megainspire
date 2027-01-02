<?php

namespace App\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Identity\Support\RoleName;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'is_active', 'locale', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable, SoftDeletes;

    protected $attributes = ['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'bill_reminder_days' => 3];

    protected static function booted(): void
    {
        // The secret itself is hidden, so the normal audit entry would not show that it changed.
        static::updated(function (User $user): void {
            if ($user->wasChanged('app_authentication_secret')) {
                AuditLog::record($user->hasTwoStepLogin() ? 'two_step_login_on' : 'two_step_login_off', $user);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'bill_reminder_days' => 'integer',
        ];
    }

    /**
     * InspireONE admin access: active staff accounts only. Customer and Partner roles are reserved
     * for future self-service portals and can never enter /admin.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Soft-deleted users are excluded by the SoftDeletes scope and can never authenticate.
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(RoleName::staff()) && $this->can('dashboard.view'),
            default => false,
        };
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function hasTwoStepLogin(): bool
    {
        return filled($this->app_authentication_secret);
    }

    /** Super Admins can see and change everything, so a password alone is not enough for them. */
    public function mustSetUpTwoStepLogin(): bool
    {
        return ! $this->hasTwoStepLogin() && $this->isSuperAdmin();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin->value);
    }
}
