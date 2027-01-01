<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCourseInstructorRequest;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseTeamService;
use Illuminate\Http\RedirectResponse;

/**
 * Adding instructors to, and removing them from, a course's teaching team.
 */
class CourseInstructorController extends Controller
{
    public function __construct(private CourseTeamService $team) {}

    public function store(AssignCourseInstructorRequest $request, Course $course): RedirectResponse
    {
        $instructor = $this->team->assign($course, (int) $request->validated('instructor_id'));

        return redirect()->route('admin.courses.show', $course)
            ->with('success', $instructor->full_name.' now teaches "'.$course->title.'" with full access.');
    }

    public function destroy(Course $course, User $instructor): RedirectResponse
    {
        $this->team->remove($course, $instructor);

        return redirect()->route('admin.courses.show', $course)
            ->with('success', $instructor->full_name.' no longer teaches "'.$course->title.'".');
    }
}
