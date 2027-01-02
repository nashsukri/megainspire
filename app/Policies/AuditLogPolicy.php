<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;

/** Audit logs are read-only for everyone. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('audit_logs.view');
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $user->can('audit_logs.view') && $log->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
