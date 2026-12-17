<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enrolling a student in a course (FR-11).
 */
class EnrollmentService
{
    /**
     * A free course is open at once. A paid course stays Pending, with the free preview, until payment.
     *
     * @throws ValidationException
     */
    public function enroll(User $student, Course $course): Enrollment
    {
        if ($student->enrollmentFor($course) !== null) {
            $this->alreadyEnrolled();
        }

        try {
            $enrollment = DB::transaction(function () use ($student, $course): Enrollment {
                $enrollment = Enrollment::create([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'status' => $course->isFree() ? Enrollment::STATUS_ACTIVE : Enrollment::STATUS_PENDING,
                    'enrolled_at' => now(),
                ]);

                UserNotification::create([
                    'user_id' => $course->instructor_id,
                    'message' => $student->full_name.' enrolled in "'.$course->title.'".',
                    'link' => route('instructor.courses.show', $course, absolute: false),
                    'is_read' => false,
                ]);

                return $enrollment;
            });
        } catch (UniqueConstraintViolationException) {
            // A double click sent two requests at once; the first one already enrolled the student.
            $this->alreadyEnrolled();
        }

        return $enrollment;
    }

    /**
     * @throws ValidationException
     */
    private function alreadyEnrolled(): never
    {
        throw ValidationException::withMessages([
            'enrollment' => 'You are already enrolled in this course.',
        ]);
    }
}
