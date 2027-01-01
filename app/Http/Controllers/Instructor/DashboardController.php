<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Instructor dashboard (FR-22): own courses with status, students and rating and submissions waiting to be graded.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instructor = $request->user();

        $courses = $instructor->courses()
            ->withRatings()
            ->withCount(['enrollments as active_students_count' => fn (Builder $enrollment) => $enrollment->where('status', Enrollment::STATUS_ACTIVE)])
            ->latest('courses.created_at')
            ->get();

        $ungradedSubmissions = Submission::whereNull('grade')
            ->whereHas('assignment.lesson.course', fn (Builder $course) => $course->taughtBy($instructor));

        $ratedCourses = $courses->filter(fn (Course $course): bool => $course->reviews_count > 0);
        $ratingTotal = $ratedCourses->sum(fn (Course $course): float => $course->reviews_avg_rating * $course->reviews_count);
        $reviewCount = $ratedCourses->sum('reviews_count');

        return view('instructor.dashboard', [
            'stats' => [
                [
                    'label' => 'My courses',
                    'value' => $courses->count(),
                    'icon' => 'bi-journal-richtext',
                    'hint' => $courses->filter(fn (Course $course): bool => $course->isApproved())->count().' published',
                ],
                ['label' => 'Active students', 'value' => $courses->sum('active_students_count'), 'icon' => 'bi-people'],
                [
                    'label' => 'Average rating',
                    'value' => $reviewCount > 0 ? number_format($ratingTotal / $reviewCount, 1) : '–',
                    'icon' => 'bi-star',
                    'hint' => $reviewCount.' '.str('review')->plural($reviewCount),
                ],
                ['label' => 'Submissions to grade', 'value' => (clone $ungradedSubmissions)->count(), 'icon' => 'bi-clipboard-check'],
            ],
            'courses' => $courses,
            'submissionsToGrade' => $ungradedSubmissions
                ->with(['user', 'assignment.lesson.course'])
                ->oldest('submitted_at')
                ->take(5)
                ->get(),
        ]);
    }
}
