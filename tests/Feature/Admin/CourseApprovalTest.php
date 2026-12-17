<?php

namespace Tests\Feature\Admin;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_pending_courses(): void
    {
        Course::factory()->create(['title' => 'Waiting Course']);
        Course::factory()->approved()->create(['title' => 'Live Course']);

        $this->actingAs($this->admin)->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Waiting Course')
            ->assertDontSee('Live Course');
    }

    public function test_admin_previews_lessons_and_assignments(): void
    {
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->create(['course_id' => $course->id, 'title' => 'Intro Lesson', 'content' => 'Welcome to the course.']);
        Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'First Task']);

        $this->actingAs($this->admin)->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertSee('Intro Lesson')
            ->assertSee('Welcome to the course.')
            ->assertSee('First Task');
    }

    public function test_approving_publishes_the_course_and_notifies_the_instructor(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.courses.approve', $course))
            ->assertRedirect(route('admin.courses.index'));

        $this->assertSame(Course::STATUS_APPROVED, $course->fresh()->status);
        $this->assertTrue(UserNotification::where('user_id', $course->instructor_id)->where('message', 'like', '%approved%')->exists());
    }

    public function test_rejecting_needs_a_reason_that_the_instructor_sees(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.courses.reject', $course), ['rejection_reason' => ''])
            ->assertSessionHasErrorsIn('rejectCourse', 'rejection_reason');
        $this->assertSame(Course::STATUS_PENDING, $course->fresh()->status);

        $this->actingAs($this->admin)->post(route('admin.courses.reject', $course), ['rejection_reason' => 'Please add at least three lessons.'])
            ->assertRedirect(route('admin.courses.index'));

        $course->refresh();
        $this->assertSame(Course::STATUS_REJECTED, $course->status);
        $this->assertSame('Please add at least three lessons.', $course->rejection_reason);
        $this->assertTrue(UserNotification::where('user_id', $course->instructor_id)->exists());

        $this->actingAs($course->instructor)->get(route('instructor.courses.show', $course))
            ->assertSee('Please add at least three lessons.');
    }

    public function test_a_reviewed_course_cannot_be_reviewed_again(): void
    {
        $course = Course::factory()->approved()->create();

        $this->actingAs($this->admin)->post(route('admin.courses.reject', $course), ['rejection_reason' => 'Changed my mind about it.'])
            ->assertSessionHasErrors('course');

        $this->assertSame(Course::STATUS_APPROVED, $course->fresh()->status);
    }

    public function test_only_admins_can_review_courses(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($course->instructor)->post(route('admin.courses.approve', $course))->assertForbidden();
        $this->assertSame(Course::STATUS_PENDING, $course->fresh()->status);
    }
}
