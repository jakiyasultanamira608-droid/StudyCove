<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\CourseRequest;
use App\Models\Category;
use App\Models\Course;
use App\Services\CourseService;
use App\Services\LessonProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * An instructor's own courses (FR-07).
 */
class CourseController extends Controller
{
    public function __construct(private CourseService $courses) {}

    public function index(Request $request): View
    {
        return view('instructor.courses.index', [
            'courses' => $request->user()->courses()
                ->with('category')
                ->withCount(['lessons', 'enrollments'])
                ->latest('courses.created_at')
                ->paginate(12),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Course::class);

        return view('instructor.courses.create', [
            'course' => new Course,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Course::class);

        $course = $this->courses->create(
            $request->user(),
            $request->safe()->only(['title', 'description', 'category_id', 'price']),
            $request->file('thumbnail'),
        );

        return redirect()->route('instructor.courses.show', $course)
            ->with('success', 'Course created and sent for review. Now add its lessons.');
    }

    public function show(Course $course, LessonProgressService $progress): View
    {
        Gate::authorize('update', $course);

        $course->load(['category', 'instructors', 'lessons' => fn ($lessons) => $lessons->withCount('assignments')])
            ->loadCount('enrollments');

        $completedByStudent = $progress->completedCountsByStudent($course);

        return view('instructor.courses.show', [
            'course' => $course,
            'enrollments' => $course->enrollments()->with('user')->latest('enrolled_at')->get(),
            'assignments' => $course->assignments()
                ->with('lesson')
                ->withCount(['submissions', 'submissions as graded_count' => fn ($submissions) => $submissions->whereNotNull('grade')])
                ->orderBy('due_date')
                ->get(),
            'lastActivityByStudent' => $progress->lastActivityByStudent($course),
            'progressByStudent' => $completedByStudent->map(
                fn (int $completed): int => $progress->percentage($completed, $course->lessons->count()),
            ),
        ]);
    }

    public function edit(Course $course): View
    {
        Gate::authorize('update', $course);

        return view('instructor.courses.edit', [
            'course' => $course,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $resubmitted = $this->courses->update(
            $course,
            $request->safe()->only(['title', 'description', 'category_id', 'price']),
            $request->file('thumbnail'),
            $request->boolean('remove_thumbnail'),
        );

        return redirect()->route('instructor.courses.show', $course)->with('success', $resubmitted
            ? 'Changes saved. The course has been sent for review again.'
            : 'Changes saved.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('delete', $course);

        $this->courses->delete($course);

        return redirect()->route('instructor.courses.index')
            ->with('success', 'Course "'.$course->title.'" was deleted.');
    }
}
