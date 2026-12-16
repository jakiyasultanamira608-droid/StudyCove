<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\StudentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a new registration code to the pending email address.
 */
class RegistrationCodeController extends Controller
{
    public function __construct(private StudentRegistrationService $registration) {}

    public function store(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration_email');

        if ($email === null) {
            return redirect()->route('register')
                ->with('warning', 'Please fill in the registration form first.');
        }

        $this->registration->resend($email);

        return redirect()->route('register.verify')
            ->with('success', 'A new code has been sent to '.$email.'.');
    }
}
