<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

/**
 * Lesson files are private (FR-09). For now only the course's instructor and
 * administrators may download them; enrolled students are added in Phase 5.
 */
class LessonPolicy
{
    public function downloadAttachment(User $user, Lesson $lesson): bool
    {
        return $user->isAdmin() || $lesson->course->instructor_id === $user->id;
    }
}
