<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Simulated course payment (FR-12). No real money moves and no card or mobile banking details are asked for.
 *
 * All payment logic lives here, so a real gateway can later replace the simulation
 * without changing the controllers or the views.
 */
class PaymentService
{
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
     * Confirm the payment: it becomes Successful with a unique transaction ID and the enrollment becomes Active.
     * Both changes are saved together, so a student can never pay without access or get access without paying.
     *
     * @throws ValidationException
     */
    public function confirm(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            $payment = Payment::with('course')->lockForUpdate()->findOrFail($payment->id);
            $this->ensurePending($payment);

            $enrollment = Enrollment::where('user_id', $payment->user_id)
                ->where('course_id', $payment->course_id)
                ->lockForUpdate()
                ->first();

            if ($enrollment === null || ! $enrollment->isPending()) {
                $this->fail('This course is already paid for.');
            }

            $payment->update([
                'status' => Payment::STATUS_SUCCESS,
                'trx_id' => $this->uniqueCode('trx_id', fn (): string => 'TRX'.Str::upper(Str::random(10))),
            ]);

            $enrollment->update([
                'status' => Enrollment::STATUS_ACTIVE,
                'paid_at' => now(),
            ]);

            UserNotification::create([
                'user_id' => $payment->user_id,
                'message' => 'Your payment of '.$payment->formattedAmount().' for "'.$payment->course->title.'" was successful. Every lesson is now unlocked.',
                'link' => route('courses.learn', $payment->course, absolute: false),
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
