<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterStudentRequest;
use App\Services\StudentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private StudentRegistrationService $registration) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterStudentRequest $request): RedirectResponse
    {
        $this->registration->start($request->validated());

        $request->session()->put('registration_email', $request->validated('email'));

        return redirect()->route('register.verify')
            ->with('success', 'We have sent a 6-digit code to '.$request->validated('email').'.');
    }
}
