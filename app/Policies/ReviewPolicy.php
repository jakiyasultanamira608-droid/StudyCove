<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Review;
use App\Models\User;
use App\Services\LessonProgressService;

class ReviewPolicy
{
    public function __construct(private LessonProgressService $progress) {}

    /**
     * Only a student who has completed every lesson of the course may review it (FR-17).
     */
    public function create(User $user, Course $course): bool
    {
        return $user->isStudent()
            && $course->isApproved()
            && $user->enrollmentFor($course)?->isActive() === true
            && $course->lessons()->exists()
            && $this->progress->percentageFor($user, $course) === 100;
    }

    /**
     * The student can edit their own review later.
     */
    public function update(User $user, Review $review): bool
    {
        return $user->isStudent() && $review->user_id === $user->id;
    }

    /**
     * The course's instructor replies to its reviews.
     */
    public function reply(User $user, Review $review): bool
    {
        return $user->isInstructor() && $review->course->instructor_id === $user->id;
    }
}
