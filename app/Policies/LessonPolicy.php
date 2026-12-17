<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

/**
 * Who may open a lesson, its file, and mark it complete (FR-09, FR-11, FR-13).
 *
 * Checked on the server for every lesson page, file download and "mark complete".
 */
class LessonPolicy
{
    public function view(User $user, Lesson $lesson): bool
    {
        if ($user->isAdmin() || $lesson->course->instructor_id === $user->id) {
            return true;
        }

        if (! $user->isStudent() || ! $lesson->course->isApproved()) {
            return false;
        }

        $enrollment = $user->enrollmentFor($lesson->course);

        if ($enrollment === null) {
            return false;
        }

        // An unpaid enrollment opens only the free preview lessons.
        return $enrollment->isActive() || $lesson->isFreePreview();
    }

    public function downloadAttachment(User $user, Lesson $lesson): bool
    {
        return $this->view($user, $lesson);
    }

    public function complete(User $user, Lesson $lesson): bool
    {
        return $user->isStudent() && $this->view($user, $lesson);
    }
}
