<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\LessonProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LessonProgressService $progress): View
    {
        $student = $request->user();

        $recentEnrollments = $student->enrollments()
            ->with(['course' => fn ($course) => $course->withCount('lessons')])
            ->latest('enrolled_at')
            ->take(3)
            ->get();

        $completedByCourse = $progress->completedCountsByCourse($student);

        return view('student.dashboard', [
            'stats' => [
                ['label' => 'Enrolled courses', 'value' => $student->enrollments()->where('status', Enrollment::STATUS_ACTIVE)->count(), 'icon' => 'bi-journal-bookmark'],
                ['label' => 'Lessons completed', 'value' => $student->lessonProgress()->where('is_completed', true)->count(), 'icon' => 'bi-check2-circle'],
                ['label' => 'Assignments submitted', 'value' => $student->submissions()->count(), 'icon' => 'bi-upload'],
                ['label' => 'Unread notifications', 'value' => $student->userNotifications()->where('is_read', false)->count(), 'icon' => 'bi-bell'],
            ],
            'recentEnrollments' => $recentEnrollments,
            'progressByCourse' => $recentEnrollments->mapWithKeys(fn (Enrollment $enrollment): array => [
                $enrollment->course_id => $progress->percentage(
                    $completedByCourse[$enrollment->course_id] ?? 0,
                    $enrollment->course->lessons_count,
                ),
            ]),
        ]);
    }
}
