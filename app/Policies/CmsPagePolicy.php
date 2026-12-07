<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use Illuminate\Database\Eloquent\Model;

/** Content permissions, plus: pages bound to website routes (About, Privacy, Terms...) cannot be deleted. */
class CmsPagePolicy extends ContentPolicy
{
    public function delete(User $user, Model $model): bool
    {
        /** @var CmsPage $model */
        return ! $model->isRouted() && parent::delete($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
