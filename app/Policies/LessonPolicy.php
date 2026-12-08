<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

/**
 * A teacher changes a lesson and its marks only while the lesson is recent; after that the
 * journal is closed for them and only the academic office can correct it.
 */
class LessonPolicy
{
    public function update(User $user, Lesson $lesson): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $lesson->journal?->teacher_id === $user->getKey()
            && $lesson->isOpenForMarks();
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $this->update($user, $lesson);
    }

    /**
     * Setting, changing and clearing marks of the lesson.
     */
    public function mark(User $user, Lesson $lesson): bool
    {
        return $this->update($user, $lesson);
    }
}
