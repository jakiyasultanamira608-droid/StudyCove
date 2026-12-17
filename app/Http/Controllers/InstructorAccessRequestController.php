<?php

namespace App\Http\Controllers;

use App\Http\Requests\Instructor\StoreAccessRequestRequest;
use App\Services\InstructorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * "Teach on StudyCove": a guest asks for access with their email (FR-05, step 1).
 */
class InstructorAccessRequestController extends Controller
{
    public function __construct(private InstructorInvitationService $invitations) {}

    public function create(): View
    {
        return view('instructor-onboarding.request');
    }

    public function store(StoreAccessRequestRequest $request): RedirectResponse
    {
        $this->invitations->request($request->validated('email'));

        return redirect()->route('instructor.apply')->with(
            'success',
            'Thank you! Your request has been sent. We will email '.$request->validated('email').' once an administrator has reviewed it.',
        );
    }
}
