<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy mapping standard abilities to permission names.
 * Subclasses set $viewPermission / $managePermission.
 */
abstract class PermissionPolicy
{
    protected string $viewPermission;

    protected string $managePermission;

    public function viewAny(User $user): bool
    {
        return $user->can($this->viewPermission) || $user->can($this->managePermission);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can($this->managePermission);
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can($this->managePermission);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can($this->managePermission);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can($this->managePermission);
    }

    public function restore(User $user, Model $model): bool
    {
        return $user->can($this->managePermission);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can($this->managePermission);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->can($this->managePermission);
    }
}
