<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'users.manage';

    protected string $managePermission = 'users.manage';

    /** Staff cannot delete themselves; only a Super Admin may modify another Super Admin. */
    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && (! $model->isSuperAdmin() || $user->isSuperAdmin());
    }

    /** Your own is managed under Profile, where the password is asked. */
    public function resetTwoStepLogin(User $user, User $model): bool
    {
        return $this->update($user, $model) && ! $user->is($model);
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && ! $user->is($model) && (! $model->isSuperAdmin() || $user->isSuperAdmin());
    }
}
