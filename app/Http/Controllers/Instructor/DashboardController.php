<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instructor = $request->user();

        $ownCourse = fn (Builder $course): Builder => $course->where('instructor_id', $instructor->id);

        return view('instructor.dashboard', [
            'stats' => [
                ['label' => 'My courses', 'value' => $instructor->courses()->count(), 'icon' => 'bi-journal-richtext'],
                ['label' => 'Published courses', 'value' => $instructor->courses()->where('status', 'approved')->count(), 'icon' => 'bi-patch-check'],
                ['label' => 'Active enrollments', 'value' => Enrollment::where('status', 'active')->whereHas('course', $ownCourse)->count(), 'icon' => 'bi-people'],
                ['label' => 'Submissions to grade', 'value' => Submission::whereNull('graded_at')->whereHas('assignment.lesson.course', $ownCourse)->count(), 'icon' => 'bi-clipboard-check'],
            ],
        ]);
    }
}
