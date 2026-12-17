<?php

namespace App\Http\Controllers;

use App\Http\Requests\Instructor\VerifyInvitationCodeRequest;
use App\Models\InstructorAccessRequest;
use App\Services\InstructorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Checks the emailed invitation code, either from the one-time link or by email and code (FR-05, step 4).
 */
class InstructorInvitationController extends Controller
{
    public const SESSION_KEY = 'instructor_invitation_id';

    public function __construct(private InstructorInvitationService $invitations) {}

    public function show(string $token): View|RedirectResponse
    {
        $accessRequest = $this->invitations->findByToken($token);

        if ($accessRequest === null || ! $accessRequest->invitationIsOpen()) {
            return $this->invalidInvitation();
        }

        return view('instructor-onboarding.verify', [
            'action' => route('instructor.invitation.verify', $token),
            'email' => $accessRequest->email,
        ]);
    }

    public function verify(VerifyInvitationCodeRequest $request, string $token): RedirectResponse
    {
        $accessRequest = $this->invitations->findByToken($token);

        if ($accessRequest === null) {
            return $this->invalidInvitation();
        }

        $this->invitations->verify($accessRequest, $request->validated('code'), InstructorAccessRequest::METHOD_LINK);

        return $this->startApplication($request, $accessRequest);
    }

    public function createWithCode(): View
    {
        return view('instructor-onboarding.verify', [
            'action' => route('instructor.code.verify'),
            'email' => null,
        ]);
    }

    public function verifyWithCode(VerifyInvitationCodeRequest $request): RedirectResponse
    {
        $accessRequest = $this->invitations->findOpenInvitationFor($request->validated('email'));

        if ($accessRequest === null) {
            throw ValidationException::withMessages([
                'code' => 'We could not find an open invitation for this email. Please check the email address.',
            ]);
        }

        $this->invitations->verify($accessRequest, $request->validated('code'), InstructorAccessRequest::METHOD_CODE);

        return $this->startApplication($request, $accessRequest);
    }

    private function startApplication(Request $request, InstructorAccessRequest $accessRequest): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, $accessRequest->id);

        return redirect()->route('instructor.application.create')
            ->with('success', 'Your email is verified. Please fill in your application.');
    }

    private function invalidInvitation(): RedirectResponse
    {
        return redirect()->route('instructor.apply')
            ->with('error', 'This invitation link is invalid, has expired or has already been used. You can send a new request below.');
    }
}
