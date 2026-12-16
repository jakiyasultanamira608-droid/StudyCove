<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyRegistrationCodeRequest;
use App\Services\StudentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistrationVerificationController extends Controller
{
    public function __construct(private StudentRegistrationService $registration) {}

    public function create(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('registration_email');

        if ($email === null || ! $this->registration->hasPending($email)) {
            return redirect()->route('register')
                ->with('warning', 'Please fill in the registration form first.');
        }

        return view('auth.verify-registration', [
            'email' => $email,
            'resendIn' => $this->registration->secondsUntilResendAllowed($email),
            'codeLifetime' => StudentRegistrationService::CODE_LIFETIME_MINUTES,
        ]);
    }

    public function store(VerifyRegistrationCodeRequest $request): RedirectResponse
    {
        $email = $request->session()->get('registration_email');

        if ($email === null) {
            return redirect()->route('register')
                ->with('warning', 'Please fill in the registration form first.');
        }

        $user = $this->registration->verify($email, $request->validated('code'));

        $request->session()->forget('registration_email');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Welcome to StudyCove, '.$user->full_name.'! Your account is ready.');
    }
}
