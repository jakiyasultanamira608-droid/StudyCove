<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

/**
 * Creating and editing assignments is part of managing a course's lessons (CoursePolicy::manageLessons).
 */
class AssignmentPolicy
{
    /**
     * Only a student with full (Active) access to the course can hand in work.
     * The due date and grading rules are checked by SubmissionService, which explains them to the student.
     */
    public function submit(User $user, Assignment $assignment): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        $course = $assignment->lesson->course;

        return $course->isApproved() && $user->enrollmentFor($course)?->isActive() === true;
    }
}
