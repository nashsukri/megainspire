<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;

/** Personal commitments: the owner only. Company commitments: the company's managers only. */
class CommitmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.use');
    }

    public function view(User $user, Commitment $commitment): bool
    {
        return $this->viewAny($user) && ($commitment->isPersonal()
            ? $commitment->user_id === $user->getKey()
            : $commitment->company->isManagedBy($user));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Commitment $commitment): bool
    {
        return $this->view($user, $commitment);
    }

    public function pay(User $user, Commitment $commitment): bool
    {
        return $this->view($user, $commitment);
    }

    public function delete(User $user, Commitment $commitment): bool
    {
        return $this->view($user, $commitment);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
