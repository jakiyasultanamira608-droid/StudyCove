<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ReviewRequest;
use App\Models\Course;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Write or edit the student's review of a course they completed (FR-17).
 */
class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function save(ReviewRequest $request, Course $course): RedirectResponse
    {
        $student = $request->user();
        $existing = $student->reviews()->where('course_id', $course->id)->first();

        if ($existing !== null) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', [Review::class, $course]);
        }

        $review = $this->reviews->save($student, $course, $request->integer('rating'), $request->validated('comment'));

        return redirect()->route('courses.show', $course)
            ->withFragment('review-'.$review->id)
            ->with('success', $existing !== null ? 'Your review was updated.' : 'Thank you! Your review was posted.');
    }
}
