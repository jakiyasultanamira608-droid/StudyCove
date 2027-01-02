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
 * Checkout for a pending paid enrollment (FR-12): pay through the SSLCommerz sandbox,
 * or with the built-in demo payment when services.demo_payment is switched on.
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
            'demoPayment' => (bool) config('services.demo_payment'),
        ]);
    }

    /**
     * Send the student to the SSLCommerz payment page.
     */
    public function pay(Payment $payment): RedirectResponse
    {
        Gate::authorize('pay', $payment);

        return redirect()->away($this->payments->payOnline($payment));
    }

    /**
     * Where the student lands after SSLCommerz. The outcome comes from our own saved payment.
     */
    public function result(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('pay', $payment);

        $payment->load('course');

        if ($payment->isSuccessful()) {
            return $this->toInvoice($payment);
        }

        if ($payment->status === Payment::STATUS_FAILED) {
            return redirect()->route('courses.show', $payment->course)
                ->with('warning', $request->query('outcome') === 'cancelled'
                    ? 'Payment cancelled. You can still open the free preview lessons and pay whenever you are ready.'
                    : 'The payment did not go through. No money was taken. You can try again from the course page.');
        }

        return redirect()->route('checkout.show', $payment->course)
            ->with('error', 'We could not confirm this payment with SSLCommerz yet. Please try again. If money was taken, contact the administrator with order reference '.$payment->order_ref.'.');
    }

    /**
     * The built-in demo payment. It exists only while services.demo_payment is switched on.
     */
    public function confirm(Payment $payment): RedirectResponse
    {
        abort_unless(config('services.demo_payment'), 404);
        Gate::authorize('pay', $payment);

        return $this->toInvoice($this->payments->confirm($payment));
    }

    /**
     * After paying, the student sees their invoice, with a button to start learning.
     */
    private function toInvoice(Payment $payment): RedirectResponse
    {
        return redirect()->route('payments.invoice', $payment)
            ->with('success', 'Payment successful. Transaction ID: '.$payment->trx_id.'. Every lesson is now unlocked. Here is your invoice.');
    }

    public function cancel(Payment $payment): RedirectResponse
    {
        Gate::authorize('pay', $payment);

        $this->payments->cancel($payment);

        return redirect()->route('courses.show', $payment->course)
            ->with('warning', 'Payment cancelled. You can still open the free preview lessons and pay whenever you are ready.');
    }
}
