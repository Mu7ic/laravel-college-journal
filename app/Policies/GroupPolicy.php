<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

/**
 * Only the academic office manages this directory.
 */
class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Group $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Group $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Group $model): bool
    {
        return $user->isAdmin();
    }
}
