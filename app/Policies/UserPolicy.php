<?php

namespace App\Policies;

use App\Models\User;

/**
 * Only the academic office manages students and staff.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * On the public demo accounts are read-only, so nobody can lock others out by changing a password.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() && ! self::isDemo();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin() && ! self::isDemo();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $model->is($user) && ! self::isDemo();
    }

    private static function isDemo(): bool
    {
        return config('journal.demo') === true;
    }
}
