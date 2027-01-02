<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SslCommerzPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const GATEWAY_PAGE = 'https://sandbox.sslcommerz.com/EasyCheckOut/testcde1234';

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.demo_payment' => false,
            'services.sslcommerz.store_id' => 'teststore',
            'services.sslcommerz.store_password' => 'test-secret',
            'services.sslcommerz.base_url' => 'https://sandbox.sslcommerz.com',
        ]);
        Http::preventStrayRequests();

        $this->student = User::factory()->create(['full_name' => 'Ayesha Rahman', 'phone' => '01711000201']);
        $this->course = Course::factory()->approved()->create(['title' => 'Basic PHP', 'price' => 500]);
        Enrollment::factory()->pending()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    public function test_checkout_offers_sslcommerz_and_not_the_demo_payment(): void
    {
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->get(route('checkout.show', $this->course))
            ->assertSee('Pay ৳500 with SSLCommerz')
            ->assertSee(route('checkout.pay', $payment))
            ->assertDontSee('Demo payment mode');
    }

    public function test_paying_starts_a_session_for_our_order_and_sends_the_student_to_sslcommerz(): void
    {
        $this->fakeGateway();
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->post(route('checkout.pay', $payment))->assertRedirect(self::GATEWAY_PAGE);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            && $request['store_id'] === 'teststore'
            && $request['store_passwd'] === 'test-secret'
            && preg_match('/^'.preg_quote($payment->order_ref, '/').'-[A-Z0-9]{4}$/', $request['tran_id']) === 1
            && $request['total_amount'] === '500.00'
            && $request['currency'] === 'BDT'
            && $request['success_url'] === route('payments.sslcommerz.success')
            && $request['cus_name'] === 'Ayesha Rahman'
            && $request['cus_phone'] === '01711000201');
    }

    public function test_paying_again_for_the_same_order_uses_a_new_transaction_id(): void
    {
        $this->fakeGateway();
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->post(route('checkout.pay', $payment))->assertRedirect(self::GATEWAY_PAGE);
        $this->actingAs($this->student)->post(route('checkout.pay', $payment))->assertRedirect(self::GATEWAY_PAGE);

        $transactionIds = Http::recorded()->map(fn (array $exchange): string => $exchange[0]['tran_id']);

        $this->assertCount(2, $transactionIds);
        $this->assertNotSame($transactionIds[0], $transactionIds[1]);
        $this->assertTrue($payment->fresh()->isPending());
    }

    public function test_a_refused_session_shows_the_gateway_reason(): void
    {
        Http::fake(['sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'FAILED', 'failedreason' => 'Store Credential Error Or Store is De-active'])]);
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->from(route('checkout.show', $this->course))
            ->post(route('checkout.pay', $payment))
            ->assertRedirect(route('checkout.show', $this->course))
            ->assertSessionHasErrors(['payment' => 'The payment gateway could not start the payment: Store Credential Error Or Store is De-active Please try again.']);
    }

    public function test_a_payment_confirmed_by_sslcommerz_unlocks_the_course(): void
    {
        $payment = $this->openCheckout();
        $this->fakeGateway(validation: $this->validRecord($payment));

        $response = $this->post(route('payments.sslcommerz.success'), ['tran_id' => $this->attempt($payment), 'val_id' => 'VAL123', 'status' => 'VALID'])
            ->assertStatus(303)
            ->assertRedirect(route('checkout.result', ['payment' => $payment->id, 'outcome' => 'paid']));

        // No session is started on the way back, so the student's real login cookie is never replaced.
        $response->assertCookieMissing(config('session.cookie'));

        $payment->refresh();
        $this->assertTrue($payment->isSuccessful());
        $this->assertSame('BANK-TRX-9876', $payment->trx_id);
        $this->assertTrue($this->student->enrollmentFor($this->course)->isActive());

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php')
            && $request['val_id'] === 'VAL123'
            && $request['store_id'] === 'teststore');

        $this->actingAs($this->student)->get(route('checkout.result', ['payment' => $payment->id, 'outcome' => 'paid']))
            ->assertRedirect(route('payments.invoice', $payment))
            ->assertSessionHas('success', 'Payment successful. Transaction ID: BANK-TRX-9876. Every lesson is now unlocked. Here is your invoice.');
    }

    public function test_a_forged_success_is_not_accepted(): void
    {
        $payment = $this->openCheckout();
        $this->fakeGateway(validation: ['status' => 'INVALID_TRANSACTION']);

        $this->post(route('payments.sslcommerz.success'), ['tran_id' => $this->attempt($payment), 'val_id' => 'FAKE', 'status' => 'VALID']);

        $this->assertTrue($payment->fresh()->isPending());
        $this->assertTrue($this->student->enrollmentFor($this->course)->isPending());

        $this->actingAs($this->student)->get(route('checkout.result', ['payment' => $payment->id, 'outcome' => 'paid']))
            ->assertRedirect(route('checkout.show', $this->course))
            ->assertSessionHas('error');
    }

    public function test_a_validated_payment_must_match_our_amount_and_order(): void
    {
        $payment = $this->openCheckout();

        foreach ([['amount' => '50.00', 'currency_amount' => '50.00'], ['tran_id' => 'ORD-SOMEONE-ELSE'], ['currency_type' => 'USD']] as $changed) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            $this->fakeGateway(validation: [...$this->validRecord($payment), ...$changed]);

            $this->post(route('payments.sslcommerz.success'), ['tran_id' => $this->attempt($payment), 'val_id' => 'VAL123']);

            $this->assertTrue($payment->fresh()->isPending(), 'Accepted a payment with '.json_encode($changed));
        }
    }

    public function test_failed_and_cancelled_payments_keep_the_enrollment_pending(): void
    {
        $payment = $this->openCheckout();

        $this->post(route('payments.sslcommerz.cancel'), ['tran_id' => $this->attempt($payment)])
            ->assertRedirect(route('checkout.result', ['payment' => $payment->id, 'outcome' => 'cancelled']));

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertTrue($this->student->enrollmentFor($this->course)->isPending());

        $this->actingAs($this->student)->get(route('checkout.result', ['payment' => $payment->id, 'outcome' => 'cancelled']))
            ->assertRedirect(route('courses.show', $this->course))
            ->assertSessionHas('warning', 'Payment cancelled. You can still open the free preview lessons and pay whenever you are ready.');

        $retry = $this->openCheckout();
        $this->assertNotSame($payment->order_ref, $retry->order_ref);

        $this->post(route('payments.sslcommerz.fail'), ['tran_id' => $this->attempt($retry)]);
        $this->actingAs($this->student)->get(route('checkout.result', ['payment' => $retry->id, 'outcome' => 'failed']))
            ->assertSessionHas('warning', 'The payment did not go through. No money was taken. You can try again from the course page.');
    }

    public function test_the_ipn_confirms_a_payment_once(): void
    {
        $payment = $this->openCheckout();
        $this->fakeGateway(validation: $this->validRecord($payment));

        $this->post(route('payments.sslcommerz.ipn'), ['tran_id' => $this->attempt($payment), 'val_id' => 'VAL123', 'status' => 'VALID'])->assertOk();
        $this->post(route('payments.sslcommerz.success'), ['tran_id' => $this->attempt($payment), 'val_id' => 'VAL123']);

        $this->assertTrue($payment->fresh()->isSuccessful());
        $this->assertSame(1, Payment::where('status', Payment::STATUS_SUCCESS)->count());
        Http::assertSentCount(1);
    }

    public function test_an_unknown_order_goes_back_to_the_home_page(): void
    {
        $this->post(route('payments.sslcommerz.success'), ['tran_id' => 'ORD-UNKNOWN', 'val_id' => 'VAL123'])->assertRedirect(route('home'));
        $this->post(route('payments.sslcommerz.fail'), [])->assertRedirect(route('home'));
    }

    public function test_students_cannot_pay_or_see_someone_elses_payment(): void
    {
        $payment = $this->openCheckout();
        $otherStudent = User::factory()->create();

        $this->actingAs($otherStudent)->post(route('checkout.pay', $payment))->assertForbidden();
        $this->actingAs($otherStudent)->get(route('checkout.result', $payment))->assertForbidden();
        Http::assertNothingSent();
    }

    private function fakeGateway(array $validation = []): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'sessionkey' => 'ABC', 'GatewayPageURL' => self::GATEWAY_PAGE]),
            'sandbox.sslcommerz.com/validator/*' => Http::response($validation),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validRecord(Payment $payment): array
    {
        return [
            'status' => 'VALID',
            'tran_id' => $this->attempt($payment),
            'val_id' => 'VAL123',
            'amount' => '500.00',
            'store_amount' => '487.50',
            'currency' => 'BDT',
            'currency_type' => 'BDT',
            'currency_amount' => '500.00',
            'bank_tran_id' => 'BANK-TRX-9876',
            'card_type' => 'BKASH-BKash',
        ];
    }

    /**
     * The tran_id SSLCommerz sends back for one attempt to pay this order.
     */
    private function attempt(Payment $payment): string
    {
        return $payment->order_ref.'-AB12';
    }

    private function openCheckout(): Payment
    {
        $this->actingAs($this->student)->get(route('checkout.show', $this->course));

        return Payment::where('status', Payment::STATUS_PENDING)->latest('id')->firstOrFail();
    }
}
