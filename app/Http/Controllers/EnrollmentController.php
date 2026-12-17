<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function store(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('enroll', $course);

        $enrollment = $this->enrollments->enroll($request->user(), $course);

        if ($enrollment->isActive()) {
            return redirect()->route('courses.learn', $course)
                ->with('success', 'You are enrolled in "'.$course->title.'". Enjoy the course!');
        }

        return redirect()->route('courses.show', $course)
            ->with('success', 'You are enrolled. The first two lessons are a free preview. Complete the payment to unlock every lesson.');
    }
}
