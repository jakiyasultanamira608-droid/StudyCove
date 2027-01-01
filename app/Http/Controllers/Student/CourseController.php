<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\LessonProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My Courses": every course the student is enrolled in, with status and progress (FR-11, FR-13).
 */
class CourseController extends Controller
{
    public function __construct(private LessonProgressService $progress) {}

    public function index(Request $request): View
    {
        $student = $request->user();

        $enrollments = $student->enrollments()
            ->with(['course' => fn ($course) => $course->with(['instructors', 'category'])->withCount('lessons')])
            ->latest('enrolled_at')
            ->get();

        $completedByCourse = $this->progress->completedCountsByCourse($student);

        return view('student.courses.index', [
            'enrollments' => $enrollments,
            'progressByCourse' => $enrollments->mapWithKeys(fn ($enrollment): array => [
                $enrollment->course_id => $this->progress->percentage(
                    $completedByCourse[$enrollment->course_id] ?? 0,
                    $enrollment->course->lessons_count,
                ),
            ]),
        ]);
    }
}
