<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests cover the built-in demo payment; SslCommerzPaymentTest covers the gateway.
        config(['services.demo_payment' => true]);

        $this->student = User::factory()->create();
        $this->course = Course::factory()->approved()->create(['title' => 'Basic PHP', 'price' => 500]);
        Enrollment::factory()->pending()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    public function test_opening_checkout_creates_a_pending_payment_for_the_full_price(): void
    {
        $this->actingAs($this->student)->get(route('checkout.show', $this->course))
            ->assertOk()
            ->assertSee('Basic PHP')
            ->assertSee('৳500')
            ->assertSee('Demo payment mode');

        $payment = Payment::sole();
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('500.00', $payment->amount);
        $this->assertNull($payment->trx_id);
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $payment->order_ref);
    }

    public function test_opening_checkout_again_reuses_the_pending_payment(): void
    {
        $this->actingAs($this->student)->get(route('checkout.show', $this->course));
        $this->actingAs($this->student)->get(route('checkout.show', $this->course));

        $this->assertSame(1, Payment::count());
    }

    public function test_confirming_activates_the_enrollment_and_notifies_the_student(): void
    {
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->post(route('checkout.confirm', $payment))
            ->assertRedirect(route('courses.learn', $this->course))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_SUCCESS, $payment->status);
        $this->assertMatchesRegularExpression('/^TRX[A-Z0-9]{10}$/', $payment->trx_id);

        $enrollment = $this->student->enrollmentFor($this->course);
        $this->assertTrue($enrollment->isActive());
        $this->assertNotNull($enrollment->paid_at);

        $this->assertTrue(UserNotification::where('user_id', $this->student->id)->where('message', 'like', '%was successful%')->exists());
    }

    public function test_every_lesson_is_unlocked_after_payment(): void
    {
        $lessons = collect([1, 2, 3])->map(fn (int $order) => Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => $order]));
        $lockedLesson = route('courses.lessons.show', [$this->course, $lessons[2]]);

        $this->actingAs($this->student)->get($lockedLesson)->assertRedirect(route('courses.show', $this->course));

        $this->actingAs($this->student)->post(route('checkout.confirm', $this->openCheckout()));

        $this->actingAs($this->student)->get($lockedLesson)->assertOk();
    }

    public function test_cancelling_marks_the_payment_failed_and_keeps_the_enrollment_pending(): void
    {
        $payment = $this->openCheckout();

        $this->actingAs($this->student)->post(route('checkout.cancel', $payment))
            ->assertRedirect(route('courses.show', $this->course))
            ->assertSessionHas('warning');

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertTrue($this->student->enrollmentFor($this->course)->isPending());
    }

    public function test_the_student_can_try_again_after_cancelling(): void
    {
        $this->actingAs($this->student)->post(route('checkout.cancel', $this->openCheckout()));

        $retry = $this->openCheckout();

        $this->assertSame(2, Payment::count());
        $this->assertTrue($retry->isPending());
        $this->actingAs($this->student)->post(route('checkout.confirm', $retry))->assertRedirect(route('courses.learn', $this->course));
    }

    public function test_a_payment_cannot_be_confirmed_twice_or_after_cancelling(): void
    {
        $paid = $this->openCheckout();
        $this->actingAs($this->student)->post(route('checkout.confirm', $paid));
        $firstTransactionId = $paid->fresh()->trx_id;

        $this->actingAs($this->student)->post(route('checkout.confirm', $paid))->assertSessionHasErrors('payment');
        $this->assertSame($firstTransactionId, $paid->fresh()->trx_id);

        $otherCourse = Course::factory()->approved()->create(['price' => 900]);
        Enrollment::factory()->pending()->create(['user_id' => $this->student->id, 'course_id' => $otherCourse->id]);
        $cancelled = Payment::factory()->failed()->create(['user_id' => $this->student->id, 'course_id' => $otherCourse->id]);

        $this->actingAs($this->student)->post(route('checkout.confirm', $cancelled))->assertSessionHasErrors('payment');
        $this->assertTrue($this->student->enrollmentFor($otherCourse)->isPending());
    }

    public function test_students_cannot_confirm_or_cancel_someone_elses_payment(): void
    {
        $payment = $this->openCheckout();
        $otherStudent = User::factory()->create();

        $this->actingAs($otherStudent)->post(route('checkout.confirm', $payment))->assertForbidden();
        $this->actingAs($otherStudent)->post(route('checkout.cancel', $payment))->assertForbidden();

        $this->assertTrue($payment->fresh()->isPending());
    }

    public function test_the_demo_payment_is_refused_while_it_is_switched_off(): void
    {
        $payment = $this->openCheckout();
        config(['services.demo_payment' => false]);

        $this->actingAs($this->student)->get(route('checkout.show', $this->course))
            ->assertDontSee(route('checkout.confirm', $payment))
            ->assertSee(route('checkout.pay', $payment));

        $this->actingAs($this->student)->post(route('checkout.confirm', $payment))->assertNotFound();

        $this->assertTrue($payment->fresh()->isPending());
        $this->assertTrue($this->student->enrollmentFor($this->course)->isPending());
    }

    public function test_checkout_redirects_when_there_is_nothing_to_pay(): void
    {
        $freeCourse = Course::factory()->approved()->create(['price' => 0]);
        Enrollment::factory()->create(['user_id' => $this->student->id, 'course_id' => $freeCourse->id]);
        $notEnrolled = Course::factory()->approved()->create(['price' => 700]);

        $this->actingAs($this->student)->get(route('checkout.show', $freeCourse))->assertRedirect(route('courses.learn', $freeCourse));
        $this->actingAs($this->student)->get(route('checkout.show', $notEnrolled))->assertRedirect(route('courses.show', $notEnrolled));

        $this->assertSame(0, Payment::count());
    }

    public function test_only_students_can_open_checkout(): void
    {
        $this->post(route('checkout.confirm', Payment::factory()->create()))->assertRedirect(route('login'));

        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($instructor)->get(route('checkout.show', $this->course))->assertForbidden();
        $this->actingAs($admin)->get(route('checkout.show', $this->course))->assertForbidden();
    }

    public function test_the_course_page_links_to_checkout_for_a_pending_enrollment(): void
    {
        $this->actingAs($this->student)->get(route('courses.show', $this->course))
            ->assertSee('Complete payment')
            ->assertSee(route('checkout.show', $this->course));
    }

    private function openCheckout(): Payment
    {
        $this->actingAs($this->student)->get(route('checkout.show', $this->course));

        return Payment::where('status', Payment::STATUS_PENDING)->latest('id')->firstOrFail();
    }
}
