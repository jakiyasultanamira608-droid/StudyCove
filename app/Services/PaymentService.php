<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Course payment (FR-12) through the SSLCommerz sandbox, with the built-in demo payment as a backup
 * (services.demo_payment). No real money moves and StudyCove never asks for card or mobile banking details.
 */
class PaymentService
{
    public function __construct(private SslCommerzGateway $gateway) {}

    /**
     * Open checkout for a pending paid enrollment: one pending payment for the full course price.
     * Opening checkout again (a refresh, a second tab) reuses that same payment.
     *
     * @throws ValidationException
     */
    public function startCheckout(User $student, Course $course): Payment
    {
        $enrollment = $student->enrollmentFor($course);

        if ($enrollment === null || ! $enrollment->isPending()) {
            $this->fail('There is no pending payment for this course.');
        }

        $payment = Payment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('status', Payment::STATUS_PENDING)
            ->latest('id')
            ->first();

        if ($payment !== null) {
            // Nothing has been paid yet, so a price change by the instructor still applies.
            $payment->update(['amount' => $course->price]);

            return $payment;
        }

        return Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'amount' => $course->price,
            'order_ref' => $this->uniqueCode('order_ref', fn (): string => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6))),
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    /**
     * Send the student to SSLCommerz to pay a pending payment. Returns the gateway page URL.
     *
     * @throws ValidationException
     */
    public function payOnline(Payment $payment): string
    {
        $this->ensurePending($payment);

        return $this->gateway->createSession($payment);
    }

    /**
     * SSLCommerz sent the student back as paid. The browser's word is never trusted: the payment is
     * confirmed with SSLCommerz by its val_id and must match this attempt, our amount and currency.
     *
     * Returns the matching payment (whatever its outcome), or null when the transaction is not ours.
     */
    public function completeOnlinePayment(string $transactionId, string $valId): ?Payment
    {
        $payment = $this->paymentForTransaction($transactionId);

        if ($payment === null || $payment->isSuccessful()) {
            return $payment;
        }

        $record = $valId === '' ? null : $this->gateway->validatedPayment($valId);

        $matches = $record !== null
            && ($record['tran_id'] ?? null) === $transactionId
            && ($record['currency_type'] ?? $record['currency'] ?? null) === 'BDT'
            && round((float) ($record['currency_amount'] ?? $record['amount'] ?? -1), 2) === round((float) $payment->amount, 2);

        if (! $matches) {
            Log::warning('SSLCommerz payment did not match the order.', ['tran_id' => $transactionId, 'val_id' => $valId]);

            return $payment;
        }

        try {
            // A cancelled or failed attempt can still be completed if SSLCommerz confirms it was paid.
            return $this->activate($payment, (string) ($record['bank_tran_id'] ?? '') ?: $valId, allowFailed: true);
        } catch (ValidationException) {
            // Already paid (for example by the IPN a moment earlier, or a second tab): nothing more to do.
            return $payment->fresh();
        }
    }

    /**
     * SSLCommerz sent the student back after a failed or cancelled payment. The enrollment stays Pending.
     */
    public function failOnlinePayment(string $transactionId): ?Payment
    {
        $payment = $this->paymentForTransaction($transactionId);

        if ($payment?->isPending()) {
            $this->cancel($payment);
        }

        return $payment?->fresh();
    }

    /**
     * Find our payment from an SSLCommerz tran_id (order reference plus an attempt suffix).
     */
    private function paymentForTransaction(string $transactionId): ?Payment
    {
        $orderRef = SslCommerzGateway::orderRefFromTransactionId($transactionId);

        return $orderRef === null ? null : Payment::where('order_ref', $orderRef)->first();
    }

    /**
     * The built-in demo payment: it becomes Successful with a made-up transaction ID.
     *
     * @throws ValidationException
     */
    public function confirm(Payment $payment): Payment
    {
        return $this->activate($payment, $this->uniqueCode('trx_id', fn (): string => 'TRX'.Str::upper(Str::random(10))));
    }

    /**
     * The payment becomes Successful with its transaction ID and the enrollment becomes Active.
     * Both changes are saved together, so a student can never pay without access or get access without paying.
     *
     * @throws ValidationException
     */
    private function activate(Payment $payment, string $transactionId, bool $allowFailed = false): Payment
    {
        return DB::transaction(function () use ($payment, $transactionId, $allowFailed): Payment {
            $payment = Payment::with('course')->lockForUpdate()->findOrFail($payment->id);

            if (! ($allowFailed && $payment->status === Payment::STATUS_FAILED)) {
                $this->ensurePending($payment);
            }

            $enrollment = Enrollment::where('user_id', $payment->user_id)
                ->where('course_id', $payment->course_id)
                ->lockForUpdate()
                ->first();

            if ($enrollment === null || ! $enrollment->isPending()) {
                $this->fail('This course is already paid for.');
            }

            $payment->update([
                'status' => Payment::STATUS_SUCCESS,
                'trx_id' => $transactionId,
            ]);

            $enrollment->update([
                'status' => Enrollment::STATUS_ACTIVE,
                'paid_at' => now(),
            ]);

            UserNotification::create([
                'user_id' => $payment->user_id,
                'message' => 'Your payment of '.$payment->formattedAmount().' for "'.$payment->course->title.'" was successful. Every lesson is now unlocked. Open to see your invoice.',
                'link' => route('payments.invoice', $payment, absolute: false),
                'is_read' => false,
            ]);

            return $payment;
        });
    }

    /**
     * Cancel the payment: it is marked Failed, the enrollment stays Pending and the student can try again.
     *
     * @throws ValidationException
     */
    public function cancel(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $this->ensurePending($payment);

            $payment->update(['status' => Payment::STATUS_FAILED]);

            return $payment;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensurePending(Payment $payment): void
    {
        if (! $payment->isPending()) {
            $this->fail('This payment has already been '.($payment->isSuccessful() ? 'completed' : 'cancelled').'.');
        }
    }

    /**
     * Make a code that is not used by any payment yet (the column is also unique in the database).
     *
     * @param  callable(): string  $generate
     */
    private function uniqueCode(string $column, callable $generate): string
    {
        do {
            $code = $generate();
        } while (Payment::where($column, $code)->exists());

        return $code;
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
