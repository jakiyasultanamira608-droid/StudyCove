<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\ReplyReviewRequest;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Reviews of the instructor's own courses, with one reply each (FR-17).
 */
class ReviewController extends Controller
{
    private const FILTERS = ['unanswered', 'all'];

    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request): View
    {
        $instructorId = $request->user()->id;
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'all';

        $ownReviews = Review::whereHas('course', fn (Builder $course) => $course->where('instructor_id', $instructorId));

        return view('instructor.reviews.index', [
            'reviews' => (clone $ownReviews)
                ->with(['user', 'course'])
                ->when($filter === 'unanswered', fn (Builder $query) => $query->whereNull('instructor_reply'))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'filter' => $filter,
            'counts' => [
                'unanswered' => (clone $ownReviews)->whereNull('instructor_reply')->count(),
                'all' => (clone $ownReviews)->count(),
            ],
            'averageRating' => (clone $ownReviews)->avg('rating'),
        ]);
    }

    public function reply(ReplyReviewRequest $request, Review $review): RedirectResponse
    {
        Gate::authorize('reply', $review);

        $hadReply = $review->hasReply();
        $this->reviews->reply($review, $request->validated('reply'));

        return redirect()->back(fallback: route('instructor.reviews.index'))
            ->withFragment('review-'.$review->id)
            ->with('success', $hadReply ? 'Your reply was updated.' : 'Your reply was posted. The student has been notified.');
    }
}
