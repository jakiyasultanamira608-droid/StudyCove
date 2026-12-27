<?php

namespace Tests\Feature;

use App\Mail\AssignmentReminderMail;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Reminder;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AssignmentReminderService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AssignmentReminderTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Assignment $dueSoon;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->course = Course::factory()->approved()->create(['title' => 'Web Basics']);
        $lesson = Lesson::factory()->create(['course_id' => $this->course->id]);
        $this->dueSoon = Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Landing page', 'due_date' => now()->addHours(10)]);
    }

    public function test_active_students_who_have_not_submitted_are_reminded(): void
    {
        $student = $this->enrolledStudent();

        $this->artisan('assignments:send-reminders')->expectsOutput('1 reminder sent.')->assertSuccessful();

        $this->assertTrue(Reminder::where('assignment_id', $this->dueSoon->id)->where('user_id', $student->id)->exists());
        $this->assertTrue(UserNotification::where('user_id', $student->id)->where('message', 'like', '"Landing page" in "Web Basics" is due%')->exists());
        Mail::assertQueued(AssignmentReminderMail::class, fn (AssignmentReminderMail $mail) => $mail->hasTo($student->email)
            && $mail->assignmentTitle === 'Landing page'
            && str_contains($mail->lessonUrl, '/courses/'.$this->course->id.'/lessons/'));
    }

    public function test_each_student_is_reminded_only_once(): void
    {
        $this->enrolledStudent();

        $this->assertSame(1, app(AssignmentReminderService::class)->sendDueSoon());
        $this->assertSame(0, app(AssignmentReminderService::class)->sendDueSoon());

        $this->assertSame(1, Reminder::count());
        Mail::assertQueuedCount(1);
    }

    public function test_students_who_submitted_or_have_no_full_access_are_not_reminded(): void
    {
        $submitted = $this->enrolledStudent();
        Submission::factory()->create(['assignment_id' => $this->dueSoon->id, 'user_id' => $submitted->id]);
        $this->enrolledStudent(Enrollment::STATUS_PENDING);
        User::factory()->create();

        $this->assertSame(0, app(AssignmentReminderService::class)->sendDueSoon());
        Mail::assertNothingQueued();
    }

    public function test_only_assignments_due_within_24_hours_are_included(): void
    {
        $this->dueSoon->update(['due_date' => now()->addHours(30)]);
        Assignment::factory()->create(['lesson_id' => $this->dueSoon->lesson_id, 'due_date' => now()->subHour()]);
        $this->enrolledStudent();

        $this->assertSame(0, app(AssignmentReminderService::class)->sendDueSoon());

        $this->travel(7)->hours();

        $this->assertSame(1, app(AssignmentReminderService::class)->sendDueSoon());
    }

    public function test_the_reminder_check_runs_every_six_hours(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'assignments:send-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('0 */6 * * *', $event->expression);
    }

    private function enrolledStudent(string $status = Enrollment::STATUS_ACTIVE): User
    {
        $student = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $this->course->id, 'status' => $status]);

        return $student;
    }
}
