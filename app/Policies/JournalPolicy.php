<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\User;

/**
 * The academic office decides who teaches what; a teacher works inside their own journals.
 */
class JournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Journal $journal): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $journal->teacher_id === $user->getKey());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Journal $journal): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Journal $journal): bool
    {
        return $user->isAdmin();
    }

    /**
     * Adding lessons to the journal.
     */
    public function teach(User $user, Journal $journal): bool
    {
        return $this->view($user, $journal);
    }
}
