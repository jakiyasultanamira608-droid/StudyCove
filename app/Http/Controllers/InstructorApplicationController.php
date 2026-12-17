<?php

namespace App\Http\Controllers;

use App\Http\Requests\Instructor\StoreInstructorApplicationRequest;
use App\Models\InstructorAccessRequest;
use App\Services\InstructorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The application form, available after the invitation code was verified (FR-05, steps 4-5).
 */
class InstructorApplicationController extends Controller
{
    public function __construct(private InstructorInvitationService $invitations) {}

    public function create(Request $request): View|RedirectResponse
    {
        $accessRequest = $this->verifiedAccessRequest($request);

        if ($accessRequest === null) {
            return $this->notVerified();
        }

        return view('instructor-onboarding.application', [
            'email' => $accessRequest->email,
        ]);
    }

    public function store(StoreInstructorApplicationRequest $request): RedirectResponse
    {
        $accessRequest = $this->verifiedAccessRequest($request);

        if ($accessRequest === null) {
            return $this->notVerified();
        }

        $this->invitations->submitApplication(
            $accessRequest,
            $request->safe()->except('cv'),
            $request->file('cv'),
        );

        $request->session()->forget(InstructorInvitationController::SESSION_KEY);

        return redirect()->route('instructor.application.submitted')
            ->with('application_email', $accessRequest->email);
    }

    public function submitted(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('application_email')) {
            return redirect()->route('home');
        }

        return view('instructor-onboarding.submitted', [
            'email' => $request->session()->get('application_email'),
        ]);
    }

    private function verifiedAccessRequest(Request $request): ?InstructorAccessRequest
    {
        $accessRequest = InstructorAccessRequest::find($request->session()->get(InstructorInvitationController::SESSION_KEY));

        if ($accessRequest === null || ! $accessRequest->isApproved() || $accessRequest->is_used) {
            return null;
        }

        return $accessRequest;
    }

    private function notVerified(): RedirectResponse
    {
        return redirect()->route('instructor.code')
            ->with('warning', 'Please enter the code from your invitation email first.');
    }
}
