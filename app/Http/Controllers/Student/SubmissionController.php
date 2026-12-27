<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Handing in or replacing the file for an assignment (FR-14).
 */
class SubmissionController extends Controller
{
    public function __construct(private SubmissionService $submissions) {}

    public function store(SubmitAssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('submit', $assignment);

        $hadSubmitted = $assignment->submissions()->where('user_id', $request->user()->id)->exists();
        $this->submissions->submit($request->user(), $assignment, $request->file('file'));

        $lesson = $assignment->lesson;

        return redirect()->route('courses.lessons.show', [$lesson->course_id, $lesson->id])
            ->withFragment('assignment-'.$assignment->id)
            ->with('success', $hadSubmitted
                ? 'Your file for "'.$assignment->title.'" was replaced.'
                : 'Your work for "'.$assignment->title.'" was submitted.');
    }
}
