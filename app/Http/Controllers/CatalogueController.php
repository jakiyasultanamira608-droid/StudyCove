<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Services\LessonProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public course catalogue and course details (FR-10).
 */
class CatalogueController extends Controller
{
    public const SORTS = [
        'newest' => 'Newest',
        'rating' => 'Highest rated',
        'price_low' => 'Price: low to high',
        'price_high' => 'Price: high to low',
    ];

    public function __construct(private LessonProgressService $progress) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $categoryId = $request->integer('category') ?: null;
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? $request->query('sort') : 'newest';

        $courses = Course::approved()
            ->with(['instructors', 'category'])
            ->withRatings()
            ->withCount('lessons')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('instructors', fn (Builder $instructor) => $instructor->where('full_name', 'like', "%{$search}%"));
                });
            })
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($sort === 'rating', fn (Builder $query) => $query->orderByRaw('reviews_avg_rating is null')->orderByDesc('reviews_avg_rating'))
            ->when($sort === 'price_low', fn (Builder $query) => $query->orderBy('price'))
            ->when($sort === 'price_high', fn (Builder $query) => $query->orderByDesc('price'))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('catalogue.index', [
            'courses' => $courses,
            'categories' => Category::withCount(['courses' => fn (Builder $query) => $query->approved()])->orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        abort_unless($course->isApproved(), 404);

        $course->load(['instructors.instructorProfile', 'category', 'lessons:id,course_id,title,display_order'])
            ->loadAvg('reviews', 'rating')
            ->loadCount(['reviews', 'enrollments']);

        $user = $request->user();
        $enrollment = $user?->isStudent() ? $user->enrollmentFor($course) : null;
        $completedLessonIds = $enrollment ? $this->progress->completedLessonIds($user, $course) : collect();

        if ($user === null) {
            // After signing in from this page, come back here to enroll.
            $request->session()->put('url.intended', route('courses.show', $course));
        }

        $ownReview = $enrollment ? $user->reviews()->where('course_id', $course->id)->first() : null;

        return view('catalogue.show', [
            'course' => $course,
            'reviews' => $course->reviews()->with('user')->latest()->paginate(5, pageName: 'reviews'),
            'enrollment' => $enrollment,
            'completedLessonIds' => $completedLessonIds,
            'progress' => $this->progress->percentage($completedLessonIds->count(), $course->lessons->count()),
            'ownReview' => $ownReview,
            'canReview' => $ownReview === null && $enrollment !== null && $user->can('create', [Review::class, $course]),
        ]);
    }
}
