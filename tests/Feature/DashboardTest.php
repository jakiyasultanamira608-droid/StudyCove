<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_shows_pending_payments_deadlines_and_grades(): void
    {
        $student = User::factory()->create();

        $paidCourse = Course::factory()->approved()->create(['title' => 'Basic PHP']);
        $lesson = Lesson::factory()->create(['course_id' => $paidCourse->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $paidCourse->id]);

        $unpaidCourse = Course::factory()->approved()->create(['title' => 'Advanced Laravel', 'price' => 1500]);
        Enrollment::factory()->pending()->create(['user_id' => $student->id, 'course_id' => $unpaidCourse->id]);

        Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Build a form']);
        Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Already handed in']);
        $graded = Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Variables quiz sheet']);
        Submission::factory()->graded(92)->create(['assignment_id' => $graded->id, 'user_id' => $student->id]);
        Submission::factory()->create([
            'assignment_id' => Assignment::where('title', 'Already handed in')->value('id'),
            'user_id' => $student->id,
        ]);

        $response = $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $response->assertSee('Waiting for payment')
            ->assertSee('Advanced Laravel')
            ->assertSee(route('checkout.show', $unpaidCourse))
            ->assertSee('Build a form')
            ->assertSee('Variables quiz sheet')
            ->assertSee('92');

        $this->assertSame([2, 0, 1, 1], array_column($response->viewData('stats'), 'value'));
        $this->assertSame(['Build a form'], $response->viewData('upcomingAssignments')->pluck('title')->all());
    }

    public function test_student_dashboard_hides_deadlines_from_courses_not_paid_for(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->approved()->create();
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);
        Enrollment::factory()->pending()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Locked task']);
        Assignment::factory()->create(['lesson_id' => Lesson::factory()->create()->id, 'title' => 'Someone else\'s task']);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Locked task')
            ->assertDontSee('Someone else\'s task')
            ->assertSee('Nothing due');
    }

    public function test_instructor_dashboard_shows_courses_students_rating_and_ungraded_work(): void
    {
        $course = Course::factory()->approved()->create(['title' => 'Basic PHP']);
        $instructor = $course->instructor;
        Course::factory()->create(['instructor_id' => $instructor->id, 'title' => 'Draft course']);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Landing page']);

        $students = User::factory()->count(2)->create();
        foreach ($students as $student) {
            Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        }
        Enrollment::factory()->pending()->create(['course_id' => $course->id]);
        Review::factory()->create(['course_id' => $course->id, 'user_id' => $students[0]->id, 'rating' => 5]);
        Review::factory()->create(['course_id' => $course->id, 'user_id' => $students[1]->id, 'rating' => 4]);

        Submission::factory()->create(['assignment_id' => $assignment->id, 'user_id' => $students[0]->id]);
        Submission::factory()->graded()->create(['assignment_id' => $assignment->id, 'user_id' => $students[1]->id]);
        Submission::factory()->create(); // Another instructor's course.

        $response = $this->actingAs($instructor)->get(route('instructor.dashboard'))->assertOk();

        $response->assertSee('Basic PHP')
            ->assertSee('Draft course')
            ->assertSee('Landing page')
            ->assertSee($students[0]->full_name);

        $this->assertSame([2, 2, '4.5', 1], array_column($response->viewData('stats'), 'value'));
    }

    public function test_admin_dashboard_shows_platform_totals_and_latest_payments(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->approved()->create(['price' => 500]);
        Course::factory()->create();
        Enrollment::factory()->create(['course_id' => $course->id]);
        Enrollment::factory()->pending()->create(['course_id' => $course->id]);
        Payment::factory()->successful()->create(['course_id' => $course->id, 'amount' => 500]);
        Payment::factory()->failed()->create(['course_id' => $course->id, 'amount' => 500]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertSee('Latest payments')->assertSee($course->title)->assertSee('1 payment<', false);

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame(2, $stats['Courses']['value']);
        $this->assertSame(2, $stats['Enrollments']['value']);
        $this->assertSame(Payment::formatTaka(500), $stats['Successful payments']['value']);
    }

    public function test_instructor_course_page_shows_each_students_last_activity(): void
    {
        $course = Course::factory()->approved()->create();
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->create(['lesson_id' => $lesson->id]);
        $student = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'enrolled_at' => now()->subDays(10)]);
        Submission::factory()->create(['assignment_id' => $assignment->id, 'user_id' => $student->id, 'submitted_at' => now()->subHours(3)]);

        $this->actingAs($course->instructor)
            ->get(route('instructor.courses.show', $course))
            ->assertOk()
            ->assertSee('Last activity')
            ->assertSee('3 hours ago');
    }
}
