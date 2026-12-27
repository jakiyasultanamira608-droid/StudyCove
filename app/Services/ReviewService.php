<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Course reviews and instructor replies (FR-17).
 */
class ReviewService
{
    /**
     * Write the student's one review of the course, or update it. The instructor hears about new reviews.
     */
    public function save(User $student, Course $course, int $rating, ?string $comment): Review
    {
        $values = ['rating' => $rating, 'comment' => filled($comment) ? $comment : null];
        $existing = $student->reviews()->where('course_id', $course->id)->first();

        if ($existing !== null) {
            $existing->update($values);

            return $existing;
        }

        try {
            return DB::transaction(function () use ($student, $course, $values): Review {
                $review = Review::create(['user_id' => $student->id, 'course_id' => $course->id, ...$values]);

                UserNotification::create([
                    'user_id' => $course->instructor_id,
                    'message' => $student->full_name.' rated "'.$course->title.'" '.$review->rating.' '.Str::plural('star', $review->rating).'.',
                    'link' => route('instructor.reviews.index', absolute: false),
                    'is_read' => false,
                ]);

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            // A double click sent the form twice; the first request created the review.
            return $this->save($student, $course, $rating, $comment);
        }
    }

    /**
     * Each review has one reply. The instructor can edit it; the student is told when the reply is first posted.
     */
    public function reply(Review $review, string $reply): Review
    {
        $isFirstReply = ! $review->hasReply();

        DB::transaction(function () use ($review, $reply, $isFirstReply): void {
            $review->update([
                'instructor_reply' => $reply,
                'replied_at' => now(),
            ]);

            if ($isFirstReply) {
                UserNotification::create([
                    'user_id' => $review->user_id,
                    'message' => 'The instructor replied to your review of "'.$review->course->title.'".',
                    'link' => route('courses.show', $review->course, absolute: false).'#review-'.$review->id,
                    'is_read' => false,
                ]);
            }
        });

        return $review;
    }
}
