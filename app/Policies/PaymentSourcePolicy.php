<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Expenses\Models\PaymentSource;

/** Everybody who uses the expense tracker has their own ways to pay, and sees only those. */
class PaymentSourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.use');
    }

    public function view(User $user, PaymentSource $source): bool
    {
        return $this->viewAny($user) && $source->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PaymentSource $source): bool
    {
        return $this->view($user, $source);
    }

    /** One that has been used can only be switched off, so old expenses keep its name. */
    public function delete(User $user, PaymentSource $source): bool
    {
        return $this->view($user, $source) && ! $source->isUsed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
