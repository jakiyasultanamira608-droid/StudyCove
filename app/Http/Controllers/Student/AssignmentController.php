<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every assignment in the student's active courses: open ones first, soonest due date first.
 */
class AssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user();
        $now = now();

        $assignments = Assignment::with('lesson.course')
            ->whereHas('lesson.course', fn (Builder $course) => $course
                ->where('status', Course::STATUS_APPROVED)
                ->whereHas('enrollments', fn (Builder $enrollment) => $enrollment
                    ->where('user_id', $student->id)
                    ->where('status', Enrollment::STATUS_ACTIVE)))
            ->orderByRaw('case when due_date > ? then 0 else 1 end', [$now])
            ->orderByRaw('case when due_date > ? then due_date end asc', [$now])
            ->orderBy('due_date', 'desc')
            ->paginate(15);

        return view('student.assignments.index', [
            'assignments' => $assignments,
            'submissions' => Submission::where('user_id', $student->id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id'),
        ]);
    }
}
