<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Submission;
use App\Services\LessonProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Studying a course lesson by lesson (FR-13). Access is checked by LessonPolicy on every request.
 */
class LearnController extends Controller
{
    public function __construct(private LessonProgressService $progress) {}

    /**
     * Continue where the student left off: the first open lesson not yet completed.
     */
    public function start(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();
        $lessons = $course->lessons;
        $openLessons = $lessons->filter(fn (Lesson $lesson): bool => $user->can('view', $lesson->setRelation('course', $course)));

        if ($openLessons->isEmpty()) {
            return redirect()->route('courses.show', $course)
                ->with('warning', $lessons->isEmpty() ? 'This course has no lessons yet.' : 'Please enroll to start this course.');
        }

        $completedIds = $this->progress->completedLessonIds($user, $course);
        $nextLesson = $openLessons->first(fn (Lesson $lesson): bool => ! $completedIds->contains($lesson->id)) ?? $openLessons->first();

        return redirect()->route('courses.lessons.show', [$course, $nextLesson]);
    }

    public function show(Request $request, Course $course, Lesson $lesson): View|RedirectResponse
    {
        $user = $request->user();
        $lesson->setRelation('course', $course);

        if ($user->cannot('view', $lesson)) {
            return $this->lockedLesson($user->isStudent() ? $user->enrollmentFor($course) : null, $course);
        }

        $enrollment = $user->isStudent() ? $user->enrollmentFor($course) : null;
        $lessons = $course->lessons;
        $openLessonIds = $this->openLessonIds($lessons, $enrollment);
        $completedIds = $enrollment ? $this->progress->completedLessonIds($user, $course) : collect();
        $index = $lessons->search(fn (Lesson $item): bool => $item->id === $lesson->id);
        $assignments = $lesson->assignments()->orderBy('due_date')->get();

        return view('learn.show', [
            'course' => $course,
            'lesson' => $lesson,
            'lessons' => $lessons,
            'number' => $index + 1,
            'enrollment' => $enrollment,
            'openLessonIds' => $openLessonIds,
            'completedIds' => $completedIds,
            'isCompleted' => $completedIds->contains($lesson->id),
            'previousLesson' => $index > 0 ? $lessons[$index - 1] : null,
            'nextLesson' => $lessons[$index + 1] ?? null,
            'progress' => $this->progress->percentage($completedIds->count(), $lessons->count()),
            'assignments' => $assignments,
            'submissions' => $enrollment
                ? Submission::where('user_id', $user->id)->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id')
                : collect(),
            'canSubmit' => $enrollment?->isActive() === true,
        ]);
    }

    public function complete(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $lesson->setRelation('course', $course);
        Gate::authorize('complete', $lesson);

        $completed = $request->boolean('completed');
        $this->progress->setCompleted($request->user(), $lesson, $completed);

        if (! $completed) {
            return redirect()->route('courses.lessons.show', [$course, $lesson]);
        }

        $nextLesson = $course->lessons->first(fn (Lesson $item): bool => $item->display_order > $lesson->display_order);

        if ($nextLesson !== null && $request->user()->can('view', $nextLesson->setRelation('course', $course))) {
            return redirect()->route('courses.lessons.show', [$course, $nextLesson])
                ->with('success', 'Nice work! "'.$lesson->title.'" is complete.');
        }

        return redirect()->route('courses.lessons.show', [$course, $lesson])
            ->with('success', $nextLesson === null
                ? 'Lesson complete. You have reached the end of the course!'
                : 'Lesson complete. Complete the payment to unlock the next lessons.');
    }

    /**
     * Lessons this viewer may open. Instructors and administrators (no enrollment) may open all of them.
     *
     * @param  Collection<int, Lesson>  $lessons
     * @return Collection<int, int>
     */
    private function openLessonIds(Collection $lessons, ?Enrollment $enrollment): Collection
    {
        if ($enrollment === null || $enrollment->isActive()) {
            return $lessons->pluck('id');
        }

        return $lessons->take(Enrollment::PREVIEW_LESSONS)->pluck('id');
    }

    private function lockedLesson(?Enrollment $enrollment, Course $course): RedirectResponse
    {
        abort_if($enrollment === null, 403, 'Please enroll in this course to open its lessons.');

        return redirect()->route('courses.show', $course)
            ->with('warning', 'This lesson is locked. Complete the payment to unlock every lesson.');
    }
}
