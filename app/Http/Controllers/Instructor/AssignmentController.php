<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\AssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\AssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Assignments on the lessons of an instructor's own course (FR-14), and their submissions (FR-15).
 * Routes use scoped bindings, so an assignment always belongs to the course in the URL.
 */
class AssignmentController extends Controller
{
    public function __construct(private AssignmentService $assignments) {}

    public function create(Request $request, Course $course): View|RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        if ($course->lessons()->doesntExist()) {
            return redirect()->route('instructor.courses.show', $course)
                ->with('warning', 'Add a lesson first. Every assignment belongs to a lesson.');
        }

        return view('instructor.assignments.create', [
            'course' => $course->load('lessons'),
            'assignment' => new Assignment(['lesson_id' => $request->integer('lesson') ?: null]),
        ]);
    }

    public function store(AssignmentRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $assignment = $this->assignments->create($request->validated());

        return redirect()->route('instructor.courses.show', $course)->withFragment('assignments')
            ->with('success', 'Assignment "'.$assignment->title.'" was added.');
    }

    /**
     * Every submission for the assignment, with a grading form for each one.
     */
    public function show(Course $course, Assignment $assignment): View
    {
        Gate::authorize('manageLessons', $course);

        $submissions = $assignment->submissions()->with('user')->orderBy('submitted_at')->get();

        return view('instructor.assignments.show', [
            'course' => $course,
            'assignment' => $assignment->load('lesson'),
            'submissions' => $submissions,
            'activeStudents' => $course->enrollments()->where('status', Enrollment::STATUS_ACTIVE)->count(),
        ]);
    }

    public function edit(Course $course, Assignment $assignment): View
    {
        Gate::authorize('manageLessons', $course);

        return view('instructor.assignments.edit', [
            'course' => $course->load('lessons'),
            'assignment' => $assignment,
        ]);
    }

    public function update(AssignmentRequest $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $this->assignments->update($assignment, $request->validated());

        return redirect()->route('instructor.courses.show', $course)->withFragment('assignments')
            ->with('success', 'Assignment "'.$assignment->title.'" was updated.');
    }

    public function destroy(Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $this->assignments->delete($assignment);

        return redirect()->route('instructor.courses.show', $course)->withFragment('assignments')
            ->with('success', 'Assignment "'.$assignment->title.'" was deleted.');
    }
}
