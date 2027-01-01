<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Instructors manage only the courses they teach (FR-07, FR-09). Everyone on a course's
 * teaching team has the same access, including deleting it.
 */
class CoursePolicy
{
    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function view(User $user, Course $course): bool
    {
        return $user->isAdmin() || $this->owns($user, $course);
    }

    public function update(User $user, Course $course): bool
    {
        return $this->owns($user, $course);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->owns($user, $course);
    }

    /**
     * Only students can enroll, only in approved courses (FR-11).
     */
    public function enroll(User $user, Course $course): bool
    {
        return $user->isStudent() && $course->isApproved();
    }

    /**
     * Add, edit, delete and reorder the course's lessons.
     */
    public function manageLessons(User $user, Course $course): bool
    {
        return $this->owns($user, $course);
    }

    private function owns(User $user, Course $course): bool
    {
        return $course->isTaughtBy($user);
    }
}
