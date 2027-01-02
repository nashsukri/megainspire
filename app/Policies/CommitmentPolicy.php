<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;

/** Personal commitments: the owner only. Company commitments: managers only (of both companies, when shared). */
class CommitmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.use');
    }

    public function view(User $user, Commitment $commitment): bool
    {
        return $this->viewAny($user) && $commitment->isManagedBy($user);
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
