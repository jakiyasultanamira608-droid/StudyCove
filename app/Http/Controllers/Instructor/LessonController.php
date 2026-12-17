<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\LessonRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Lessons inside an instructor's own course (FR-09). Routes use scoped bindings,
 * so a lesson always belongs to the course in the URL.
 */
class LessonController extends Controller
{
    public function __construct(private LessonService $lessons) {}

    public function create(Course $course): View
    {
        Gate::authorize('manageLessons', $course);

        return view('instructor.lessons.create', [
            'course' => $course,
            'lesson' => new Lesson,
        ]);
    }

    public function store(LessonRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $lesson = $this->lessons->create(
            $course,
            $request->safe()->only(['title', 'content', 'video_url']),
            $request->file('attachment'),
        );

        return redirect()->route('instructor.courses.show', $course)
            ->with('success', 'Lesson "'.$lesson->title.'" was added.');
    }

    public function edit(Course $course, Lesson $lesson): View
    {
        Gate::authorize('manageLessons', $course);

        return view('instructor.lessons.edit', [
            'course' => $course,
            'lesson' => $lesson,
        ]);
    }

    public function update(LessonRequest $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $this->lessons->update(
            $lesson,
            $request->safe()->only(['title', 'content', 'video_url']),
            $request->file('attachment'),
            $request->boolean('remove_attachment'),
        );

        return redirect()->route('instructor.courses.show', $course)
            ->with('success', 'Lesson "'.$lesson->title.'" was updated.');
    }

    public function destroy(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $this->lessons->delete($lesson);

        return redirect()->route('instructor.courses.show', $course)
            ->with('success', 'Lesson "'.$lesson->title.'" was deleted.');
    }

    public function move(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('manageLessons', $course);

        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $this->lessons->move($lesson, $validated['direction']);

        return redirect()->route('instructor.courses.show', $course)
            ->withFragment('lessons');
    }
}
