<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Simulated checkout for a pending paid enrollment (FR-12).
 */
class CheckoutController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $enrollment = $request->user()->enrollmentFor($course);

        if ($enrollment === null) {
            return redirect()->route('courses.show', $course)
                ->with('warning', 'Please enroll in this course before paying.');
        }

        if ($enrollment->isActive()) {
            return redirect()->route('courses.learn', $course)
                ->with('info', 'You already have full access to this course.');
        }

        return view('student.checkout.show', [
            'course' => $course->load('instructors'),
            'payment' => $this->payments->startCheckout($request->user(), $course),
        ]);
    }

    public function confirm(Payment $payment): RedirectResponse
    {
        Gate::authorize('pay', $payment);

        $payment = $this->payments->confirm($payment);

        return redirect()->route('courses.learn', $payment->course)
            ->with('success', 'Payment successful. Transaction ID: '.$payment->trx_id.'. Every lesson is now unlocked.');
    }

    public function cancel(Payment $payment): RedirectResponse
    {
        Gate::authorize('pay', $payment);

        $this->payments->cancel($payment);

        return redirect()->route('courses.show', $payment->course)
            ->with('warning', 'Payment cancelled. You can still open the free preview lessons and pay whenever you are ready.');
    }
}
