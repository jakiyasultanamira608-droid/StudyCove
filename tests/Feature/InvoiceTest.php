<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['full_name' => 'Ratul Khan', 'email' => 'ratul@example.com']);
        $course = Course::factory()->approved()->create(['title' => 'Basic PHP', 'price' => 500]);
        $this->payment = Payment::factory()->successful()->create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'amount' => 500,
            'order_ref' => 'ORD-20270102-AB12CD',
            'trx_id' => '2701021234567',
        ]);
    }

    public function test_the_student_sees_the_invoice_of_their_payment(): void
    {
        $this->actingAs($this->student)->get(route('payments.invoice', $this->payment))
            ->assertOk()
            ->assertSee('INV-20270102-AB12CD')
            ->assertSee('Paid')
            ->assertSee('Ratul Khan')
            ->assertSee('ratul@example.com')
            ->assertSee('Basic PHP')
            ->assertSee('৳500')
            ->assertSee('SSLCommerz')
            ->assertSee('2701021234567')
            ->assertSee('ORD-20270102-AB12CD')
            ->assertSee('Print or save as PDF')
            ->assertSee('Start learning');
    }

    public function test_paying_leads_to_the_invoice_and_the_notification_links_to_it(): void
    {
        config(['services.demo_payment' => true]);
        $course = Course::factory()->approved()->create(['price' => 800]);
        Enrollment::factory()->pending()->create(['user_id' => $this->student->id, 'course_id' => $course->id]);
        $this->actingAs($this->student)->get(route('checkout.show', $course));
        $payment = Payment::where('course_id', $course->id)->sole();

        $this->actingAs($this->student)->post(route('checkout.confirm', $payment))
            ->assertRedirect(route('payments.invoice', $payment));

        $this->actingAs($this->student)->get(route('payments.invoice', $payment))
            ->assertOk()
            ->assertSee('Demo payment')
            ->assertSee('Here is your invoice.');

        $notification = UserNotification::where('user_id', $this->student->id)->latest('id')->first();
        $this->assertSame(route('payments.invoice', $payment, absolute: false), $notification->link);
    }

    public function test_the_student_payments_page_lists_only_their_successful_payments(): void
    {
        Payment::factory()->create(['user_id' => $this->student->id, 'order_ref' => 'ORD-20270102-PENDNG']);
        Payment::factory()->successful()->create(['order_ref' => 'ORD-20270102-OTHERS']);

        $this->actingAs($this->student)->get(route('student.payments.index'))
            ->assertOk()
            ->assertSee('INV-20270102-AB12CD')
            ->assertSee(route('payments.invoice', $this->payment))
            ->assertDontSee('PENDNG')
            ->assertDontSee('OTHERS');

        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee(route('student.payments.index'));
    }

    public function test_the_administrator_can_open_any_invoice(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.payments.index'))->assertSee(route('payments.invoice', $this->payment));
        $this->actingAs($admin)->get(route('payments.invoice', $this->payment))
            ->assertOk()
            ->assertSee('INV-20270102-AB12CD')
            ->assertDontSee('Start learning');
    }

    public function test_nobody_else_can_open_the_invoice(): void
    {
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs(User::factory()->create())->get(route('payments.invoice', $this->payment))->assertForbidden();
        $this->actingAs($instructor)->get(route('payments.invoice', $this->payment))->assertForbidden();

        auth()->logout();
        $this->get(route('payments.invoice', $this->payment))->assertRedirect(route('login'));
    }

    public function test_unpaid_payments_have_no_invoice(): void
    {
        foreach ([Payment::factory()->create(['user_id' => $this->student->id]), Payment::factory()->failed()->create(['user_id' => $this->student->id])] as $payment) {
            $this->actingAs($this->student)->get(route('payments.invoice', $payment))->assertForbidden();
        }
    }
}
