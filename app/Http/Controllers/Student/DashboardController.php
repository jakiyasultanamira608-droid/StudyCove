<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\LessonProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Student dashboard (FR-22): courses with progress, pending payments, upcoming deadlines and recent grades.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, LessonProgressService $progress): View
    {
        $student = $request->user();

        $enrollments = $student->enrollments()
            ->with(['course' => fn ($course) => $course->withCount('lessons')])
            ->latest('enrolled_at')
            ->get();

        $completedByCourse = $progress->completedCountsByCourse($student);
        $progressByCourse = $enrollments->mapWithKeys(fn (Enrollment $enrollment): array => [
            $enrollment->course_id => $progress->percentage($completedByCourse[$enrollment->course_id] ?? 0, $enrollment->course->lessons_count),
        ]);

        $upcomingAssignments = Assignment::with('lesson.course')
            ->where('due_date', '>', now())
            ->whereHas('lesson.course', fn (Builder $course) => $course
                ->where('status', Course::STATUS_APPROVED)
                ->whereHas('enrollments', fn (Builder $enrollment) => $enrollment
                    ->where('user_id', $student->id)
                    ->where('status', Enrollment::STATUS_ACTIVE)))
            ->whereDoesntHave('submissions', fn (Builder $submission) => $submission->where('user_id', $student->id))
            ->orderBy('due_date')
            ->get();

        $activeEnrollments = $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->isActive());
        $pendingPayments = $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->isPending())->values();

        return view('student.dashboard', [
            'stats' => [
                ['label' => 'Enrolled courses', 'value' => $enrollments->count(), 'icon' => 'bi-journal-bookmark'],
                [
                    'label' => 'Courses completed',
                    'value' => $activeEnrollments->filter(fn (Enrollment $enrollment): bool => $progressByCourse[$enrollment->course_id] === 100)->count(),
                    'icon' => 'bi-trophy',
                ],
                ['label' => 'Assignments to do', 'value' => $upcomingAssignments->count(), 'icon' => 'bi-clipboard'],
                ['label' => 'Pending payments', 'value' => $pendingPayments->count(), 'icon' => 'bi-hourglass-split'],
            ],
            'activeEnrollments' => $activeEnrollments->take(4)->values(),
            'pendingPayments' => $pendingPayments,
            'progressByCourse' => $progressByCourse,
            'upcomingAssignments' => $upcomingAssignments->take(5),
            'recentGrades' => $student->submissions()
                ->with('assignment.lesson.course')
                ->whereNotNull('grade')
                ->latest('graded_at')
                ->take(5)
                ->get(),
        ]);
    }
}
