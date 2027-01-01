<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * SSLCommerz posts back here after the student pays, fails or cancels, and its server posts the IPN here.
 *
 * These requests come from another website, so the browser does not send the login cookie with them.
 * The routes therefore run without the session (starting one would sign the student out) and without
 * CSRF, and never trust the posted data: PaymentService confirms every payment with SSLCommerz itself.
 * The student is then redirected to the result page, where their normal session is back.
 */
class SslCommerzCallbackController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function success(Request $request): RedirectResponse
    {
        $payment = $this->payments->completeOnlinePayment((string) $request->input('tran_id'), (string) $request->input('val_id'));

        return $this->toResult($payment?->id, 'paid');
    }

    public function fail(Request $request): RedirectResponse
    {
        $payment = $this->payments->failOnlinePayment((string) $request->input('tran_id'));

        return $this->toResult($payment?->id, 'failed');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $payment = $this->payments->failOnlinePayment((string) $request->input('tran_id'));

        return $this->toResult($payment?->id, 'cancelled');
    }

    /**
     * Server-to-server notification. Only reachable when the site is online, not on studycove.test.
     */
    public function ipn(Request $request): Response
    {
        if (in_array($request->input('status'), ['VALID', 'VALIDATED'], true)) {
            $this->payments->completeOnlinePayment((string) $request->input('tran_id'), (string) $request->input('val_id'));
        }

        return response('OK');
    }

    private function toResult(?int $paymentId, string $outcome): RedirectResponse
    {
        if ($paymentId === null) {
            return redirect()->route('home');
        }

        // 303 makes the browser follow with a GET, which carries the student's login cookie again.
        return redirect()->route('checkout.result', ['payment' => $paymentId, 'outcome' => $outcome], 303);
    }
}
