<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\GradeSubmissionRequest;
use App\Models\Submission;
use App\Services\SubmissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Submissions across all of an instructor's courses, and grading (FR-15).
 */
class SubmissionController extends Controller
{
    private const FILTERS = ['ungraded', 'graded', 'all'];

    public function __construct(private SubmissionService $submissions) {}

    public function index(Request $request): View
    {
        $instructorId = $request->user()->id;
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'ungraded';

        $ownSubmissions = Submission::whereHas('assignment.lesson.course', fn (Builder $course) => $course->where('instructor_id', $instructorId));

        return view('instructor.submissions.index', [
            'submissions' => (clone $ownSubmissions)
                ->with(['user', 'assignment.lesson.course'])
                ->when($filter === 'ungraded', fn (Builder $query) => $query->whereNull('grade'))
                ->when($filter === 'graded', fn (Builder $query) => $query->whereNotNull('grade'))
                ->orderBy('submitted_at', $filter === 'ungraded' ? 'asc' : 'desc')
                ->paginate(15)
                ->withQueryString(),
            'filter' => $filter,
            'counts' => [
                'ungraded' => (clone $ownSubmissions)->whereNull('grade')->count(),
                'graded' => (clone $ownSubmissions)->whereNotNull('grade')->count(),
                'all' => (clone $ownSubmissions)->count(),
            ],
        ]);
    }

    public function grade(GradeSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('grade', $submission);

        $wasGraded = $submission->isGraded();
        $this->submissions->grade($submission, (float) $request->validated('grade'), $request->validated('feedback'));

        $lesson = $submission->assignment->lesson;

        return redirect()->route('instructor.courses.assignments.show', [$lesson->course_id, $submission->assignment_id])
            ->withFragment('submission-'.$submission->id)
            ->with('success', ($wasGraded ? 'Grade updated for ' : 'Graded ').$submission->user->full_name.': '.$submission->formattedGrade().' / 100.');
    }
}
