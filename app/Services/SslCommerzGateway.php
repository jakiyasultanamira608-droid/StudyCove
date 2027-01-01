<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Talks to the SSLCommerz hosted checkout (sandbox). The student pays on SSLCommerz's own page,
 * so StudyCove never sees card numbers, PINs or mobile banking passwords.
 *
 * API as used by SSLCommerz's official PHP and Laravel libraries (v4):
 * - POST /gwprocess/v4/api.php starts a session and returns GatewayPageURL.
 * - GET /validator/api/validationserverAPI.php confirms a payment by its val_id.
 */
class SslCommerzGateway
{
    private const TIMEOUT_SECONDS = 30;

    private const ATTEMPT_SUFFIX_LENGTH = 4;

    /**
     * Start a payment session and return the SSLCommerz page the student is sent to.
     *
     * @throws ValidationException
     */
    public function createSession(Payment $payment): string
    {
        $payment->loadMissing(['course', 'user']);
        $student = $payment->user;

        try {
            $response = Http::asForm()->timeout(self::TIMEOUT_SECONDS)->post($this->url('/gwprocess/v4/api.php'), [
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
                'currency' => 'BDT',
                'tran_id' => self::newTransactionId($payment->order_ref),
                'success_url' => route('payments.sslcommerz.success'),
                'fail_url' => route('payments.sslcommerz.fail'),
                'cancel_url' => route('payments.sslcommerz.cancel'),
                'ipn_url' => route('payments.sslcommerz.ipn'),
                'product_name' => $payment->course->title,
                'product_category' => 'Online course',
                'product_profile' => 'non-physical-goods',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'cus_name' => $student->full_name,
                'cus_email' => $student->email,
                // SSLCommerz requires a phone and an address; StudyCove only keeps an optional phone.
                'cus_phone' => $student->phone ?: '01700000000',
                'cus_add1' => 'Dhaka',
                'cus_city' => 'Dhaka',
                'cus_postcode' => '1000',
                'cus_country' => 'Bangladesh',
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('SSLCommerz session request failed.', ['order_ref' => $payment->order_ref, 'error' => $exception->getMessage()]);

            $this->fail('The payment gateway could not be reached. Please try again in a moment.');
        }

        $gatewayUrl = $response->json('GatewayPageURL');

        if (! $response->successful() || strtoupper((string) $response->json('status')) !== 'SUCCESS' || ! is_string($gatewayUrl) || $gatewayUrl === '') {
            Log::warning('SSLCommerz refused the payment session.', [
                'order_ref' => $payment->order_ref,
                'http_status' => $response->status(),
                'reason' => $response->json('failedreason'),
            ]);

            $this->fail('The payment gateway could not start the payment'
                .(filled($response->json('failedreason')) ? ': '.$response->json('failedreason') : '.')
                .' Please try again.');
        }

        return $gatewayUrl;
    }

    /**
     * Ask SSLCommerz whether a payment really succeeded. Returns its record, or null when it did not.
     *
     * @return array<string, mixed>|null
     */
    public function validatedPayment(string $valId): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get($this->url('/validator/api/validationserverAPI.php'), [
                'val_id' => $valId,
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'v' => 1,
                'format' => 'json',
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('SSLCommerz validation request failed.', ['val_id' => $valId, 'error' => $exception->getMessage()]);

            return null;
        }

        $record = $response->json();

        if (! $response->successful() || ! is_array($record) || ! in_array($record['status'] ?? null, ['VALID', 'VALIDATED'], true)) {
            Log::warning('SSLCommerz did not validate a payment.', ['val_id' => $valId, 'status' => is_array($record) ? ($record['status'] ?? null) : null]);

            return null;
        }

        return $record;
    }

    /**
     * SSLCommerz accepts each tran_id only once, but a student may press Pay again for the same order
     * (after going back or cancelling). Every attempt therefore gets its own tran_id: the order
     * reference followed by a short random suffix, e.g. ORD-20270101-PB0JEH-7K2Q.
     */
    public static function newTransactionId(string $orderRef): string
    {
        return $orderRef.'-'.Str::upper(Str::random(self::ATTEMPT_SUFFIX_LENGTH));
    }

    /**
     * The order reference a tran_id was made for, or null when it is not one of ours.
     */
    public static function orderRefFromTransactionId(string $transactionId): ?string
    {
        $suffixLength = self::ATTEMPT_SUFFIX_LENGTH + 1;

        if (strlen($transactionId) <= $suffixLength || $transactionId[strlen($transactionId) - $suffixLength] !== '-') {
            return null;
        }

        return substr($transactionId, 0, -$suffixLength);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.sslcommerz.base_url'), '/').$path;
    }

    /**
     * @throws ValidationException
     */
    private function storeId(): string
    {
        return (string) (config('services.sslcommerz.store_id') ?: $this->fail('Online payment is not set up yet. Please contact the administrator.'));
    }

    /**
     * @throws ValidationException
     */
    private function storePassword(): string
    {
        return (string) (config('services.sslcommerz.store_password') ?: $this->fail('Online payment is not set up yet. Please contact the administrator.'));
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
