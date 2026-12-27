<?php

namespace Tests\Feature\Instructor;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GradingTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private Course $course;

    private Assignment $assignment;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->approved()->create();
        $this->instructor = $this->course->instructor;
        $lesson = Lesson::factory()->create(['course_id' => $this->course->id]);
        $this->assignment = Assignment::factory()->create(['lesson_id' => $lesson->id, 'title' => 'Landing page']);
        $this->submission = Submission::factory()->create([
            'assignment_id' => $this->assignment->id,
            'user_id' => User::factory()->create(['full_name' => 'Efat Jahan'])->id,
        ]);
    }

    public function test_instructor_can_grade_with_feedback_and_the_student_is_notified(): void
    {
        $this->grade(['grade' => '87.5', 'feedback' => 'Clear structure. Add alt text next time.'])
            ->assertRedirect(route('instructor.courses.assignments.show', [$this->course, $this->assignment]).'#submission-'.$this->submission->id)
            ->assertSessionHas('success');

        $submission = $this->submission->fresh();
        $this->assertSame('87.50', $submission->grade);
        $this->assertSame('Clear structure. Add alt text next time.', $submission->feedback);
        $this->assertNotNull($submission->graded_at);

        $this->assertTrue(UserNotification::where('user_id', $submission->user_id)
            ->where('message', 'Your submission for "Landing page" was graded: 87.5 / 100.')
            ->exists());
    }

    public function test_a_grade_can_be_updated_later(): void
    {
        $this->grade(['grade' => '70']);
        $this->grade(['grade' => '75', 'feedback' => '']);

        $submission = $this->submission->fresh();
        $this->assertSame('75.00', $submission->grade);
        $this->assertNull($submission->feedback);
        $this->assertTrue(UserNotification::where('message', 'like', 'Your grade for "Landing page" was updated: 75 / 100.')->exists());
    }

    public function test_the_grade_must_be_between_0_and_100_with_at_most_two_decimals(): void
    {
        foreach (['', '-1', '100.5', '87.125', 'abc'] as $invalid) {
            $this->grade(['grade' => $invalid])->assertSessionHasErrorsIn('grade'.$this->submission->id, 'grade');
        }

        $this->grade(['grade' => '90', 'feedback' => str_repeat('a', 2001)])->assertSessionHasErrorsIn('grade'.$this->submission->id, 'feedback');

        $this->assertNull($this->submission->fresh()->grade);
        $this->grade(['grade' => '0'])->assertSessionHasNoErrors();
        $this->grade(['grade' => '100'])->assertSessionHasNoErrors();
    }

    public function test_other_instructors_cannot_grade(): void
    {
        $other = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs($other)
            ->put(route('instructor.submissions.grade', $this->submission), ['grade' => '50'])
            ->assertForbidden();

        $this->assertNull($this->submission->fresh()->grade);
    }

    public function test_the_assignment_page_lists_the_submissions(): void
    {
        $this->actingAs($this->instructor)->get(route('instructor.courses.assignments.show', [$this->course, $this->assignment]))
            ->assertOk()
            ->assertSee('Efat Jahan')
            ->assertSee('my-work.pdf')
            ->assertSee(route('instructor.submissions.grade', $this->submission));
    }

    public function test_the_submissions_page_shows_work_waiting_to_be_graded(): void
    {
        Submission::factory()->graded()->create(['assignment_id' => $this->assignment->id]);
        Submission::factory()->create(['user_id' => User::factory()->create(['full_name' => 'Someone Elsewhere'])->id]);

        $this->actingAs($this->instructor)->get(route('instructor.submissions.index'))
            ->assertOk()
            ->assertViewHas('submissions', fn ($submissions) => $submissions->pluck('id')->all() === [$this->submission->id])
            ->assertViewHas('counts', ['ungraded' => 1, 'graded' => 1, 'all' => 2])
            ->assertDontSee('Someone Elsewhere');

        $this->actingAs($this->instructor)->get(route('instructor.submissions.index', ['filter' => 'graded']))
            ->assertViewHas('submissions', fn ($submissions) => $submissions->count() === 1 && $submissions->first()->isGraded());
    }

    /**
     * @param  array<string, string>  $data
     */
    private function grade(array $data): TestResponse
    {
        return $this->actingAs($this->instructor)->put(route('instructor.submissions.grade', $this->submission), $data);
    }
}
