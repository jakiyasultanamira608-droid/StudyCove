<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrolling_in_a_free_course_is_active_at_once(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->approved()->create(['price' => 0]);

        $this->actingAs($student)->post(route('courses.enroll', $course))
            ->assertRedirect(route('courses.learn', $course));

        $this->assertSame(Enrollment::STATUS_ACTIVE, $student->enrollmentFor($course)->status);
    }

    public function test_enrolling_in_a_paid_course_is_pending(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->approved()->create(['price' => 1500]);

        $this->actingAs($student)->post(route('courses.enroll', $course))
            ->assertRedirect(route('courses.show', $course));

        $this->assertSame(Enrollment::STATUS_PENDING, $student->enrollmentFor($course)->status);
    }

    public function test_the_instructor_is_notified_of_a_new_enrollment(): void
    {
        $student = User::factory()->create(['full_name' => 'Karim Ahmed']);
        $course = Course::factory()->approved()->create(['price' => 0]);

        $this->actingAs($student)->post(route('courses.enroll', $course));

        $this->assertTrue(UserNotification::where('user_id', $course->instructor_id)
            ->where('message', 'like', 'Karim Ahmed enrolled%')
            ->exists());
    }

    public function test_a_student_can_enroll_only_once(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->approved()->create(['price' => 0]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)->post(route('courses.enroll', $course))->assertSessionHasErrors('enrollment');

        $this->assertSame(1, Enrollment::count());
    }

    public function test_unapproved_courses_cannot_be_enrolled_in(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();

        $this->actingAs($student)->post(route('courses.enroll', $course))->assertForbidden();
        $this->assertSame(0, Enrollment::count());
    }

    public function test_instructors_and_admins_cannot_enroll(): void
    {
        $course = Course::factory()->approved()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($instructor)->post(route('courses.enroll', $course))->assertForbidden();
        $this->actingAs($admin)->post(route('courses.enroll', $course))->assertForbidden();
        $this->assertSame(0, Enrollment::count());
    }

    public function test_guests_are_asked_to_sign_in(): void
    {
        $course = Course::factory()->approved()->create();

        $this->post(route('courses.enroll', $course))->assertRedirect(route('login'));
        $this->get(route('courses.show', $course))->assertSee('Sign in to enroll');
    }

    public function test_my_courses_shows_status_and_progress(): void
    {
        $student = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => Course::factory()->approved()->create(['title' => 'Free One'])->id]);
        Enrollment::factory()->pending()->create(['user_id' => $student->id, 'course_id' => Course::factory()->approved()->create(['title' => 'Paid One', 'price' => 900])->id]);

        $this->actingAs($student)->get(route('student.courses.index'))
            ->assertOk()
            ->assertSee('Free One')
            ->assertSee('Paid One')
            ->assertSee('Payment pending');
    }
}
