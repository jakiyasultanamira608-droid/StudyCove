<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Lesson completion and course progress (FR-13).
 *
 * Progress is the share of the course's lessons the student has completed.
 */
class LessonProgressService
{
    public function setCompleted(User $student, Lesson $lesson, bool $completed): void
    {
        LessonProgress::updateOrCreate(
            ['user_id' => $student->id, 'lesson_id' => $lesson->id],
            ['is_completed' => $completed, 'completed_at' => $completed ? now() : null],
        );
    }

    /**
     * Ids of the course's lessons the student has completed.
     *
     * @return Collection<int, int>
     */
    public function completedLessonIds(User $student, Course $course): Collection
    {
        return LessonProgress::where('user_id', $student->id)
            ->where('is_completed', true)
            ->whereIn('lesson_id', $this->lessonIdsOf($course))
            ->pluck('lesson_id');
    }

    public function percentage(int $completedLessons, int $totalLessons): int
    {
        if ($totalLessons === 0) {
            return 0;
        }

        return (int) floor($completedLessons / $totalLessons * 100);
    }

    public function percentageFor(User $student, Course $course): int
    {
        return $this->percentage(
            $this->completedLessonIds($student, $course)->count(),
            $course->lessons()->count(),
        );
    }

    /**
     * Completed lesson counts for every student of a course, keyed by user id.
     *
     * @return Collection<int, int>
     */
    public function completedCountsByStudent(Course $course): Collection
    {
        return LessonProgress::where('is_completed', true)
            ->whereIn('lesson_id', $this->lessonIdsOf($course))
            ->selectRaw('user_id, count(*) as completed')
            ->groupBy('user_id')
            ->pluck('completed', 'user_id')
            ->map(fn (mixed $count): int => (int) $count);
    }

    /**
     * Completed lesson counts for every course of a student, keyed by course id.
     *
     * @return Collection<int, int>
     */
    public function completedCountsByCourse(User $student): Collection
    {
        return LessonProgress::query()
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->where('lesson_progress.user_id', $student->id)
            ->where('lesson_progress.is_completed', true)
            ->selectRaw('lessons.course_id, count(*) as completed')
            ->groupBy('lessons.course_id')
            ->pluck('completed', 'course_id')
            ->map(fn (mixed $count): int => (int) $count);
    }

    /**
     * @return Builder<Lesson>
     */
    private function lessonIdsOf(Course $course): Builder
    {
        return Lesson::where('course_id', $course->id)->select('id');
    }
}
