<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectCourseRequest;
use App\Models\Course;
use App\Services\CourseReviewService;
use App\Services\CourseTeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Course approval (FR-08) and the course page where the admin manages the teaching team.
 */
class CourseController extends Controller
{
    private const STATUSES = [
        Course::STATUS_PENDING,
        Course::STATUS_APPROVED,
        Course::STATUS_REJECTED,
    ];

    public function __construct(private CourseReviewService $reviews) {}

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::STATUSES, true)
            ? $request->query('status')
            : Course::STATUS_PENDING;

        $courses = Course::with(['instructors', 'category'])
            ->withCount('lessons')
            ->where('status', $status)
            ->orderBy('updated_at', $status === Course::STATUS_PENDING ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.courses.index', [
            'courses' => $courses,
            'status' => $status,
            'counts' => Course::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    /**
     * Preview the full course: details, lessons and assignments.
     */
    public function show(Course $course, CourseTeamService $team): View
    {
        $course->load(['instructors', 'category', 'lessons.assignments']);

        return view('admin.courses.show', [
            'course' => $course,
            'availableInstructors' => $team->availableInstructors($course),
        ]);
    }

    public function approve(Course $course): RedirectResponse
    {
        $this->reviews->approve($course);

        return redirect()->route('admin.courses.index')
            ->with('success', '"'.$course->title.'" is approved and now visible in the catalogue.');
    }

    public function reject(RejectCourseRequest $request, Course $course): RedirectResponse
    {
        $this->reviews->reject($course, $request->validated('rejection_reason'));

        return redirect()->route('admin.courses.index')
            ->with('success', '"'.$course->title.'" was rejected. The instructor can see your reason.');
    }
}
