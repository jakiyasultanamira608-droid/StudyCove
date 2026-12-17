<?php

namespace App\Services;

use App\Models\Course;
use App\Models\UserNotification;
use Illuminate\Validation\ValidationException;

/**
 * The administrator's decision on a pending course (FR-08).
 */
class CourseReviewService
{
    public function approve(Course $course): void
    {
        $this->ensurePending($course);

        $course->update([
            'status' => Course::STATUS_APPROVED,
            'rejection_reason' => null,
        ]);

        $this->notifyInstructor($course, 'Your course "'.$course->title.'" was approved and is now in the catalogue.');
    }

    public function reject(Course $course, string $reason): void
    {
        $this->ensurePending($course);

        $course->update([
            'status' => Course::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);

        $this->notifyInstructor($course, 'Your course "'.$course->title.'" was not approved. See the reason and resubmit it.');
    }

    private function notifyInstructor(Course $course, string $message): void
    {
        UserNotification::create([
            'user_id' => $course->instructor_id,
            'message' => $message,
            'link' => route('instructor.courses.show', $course, absolute: false),
            'is_read' => false,
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function ensurePending(Course $course): void
    {
        if (! $course->isPending()) {
            throw ValidationException::withMessages([
                'course' => 'This course has already been reviewed.',
            ]);
        }
    }
}
