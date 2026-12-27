<?php

namespace Tests\Feature\Instructor;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private Course $course;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->approved()->create();
        $this->instructor = $this->course->instructor;
        $this->lesson = Lesson::factory()->create(['course_id' => $this->course->id]);
    }

    public function test_instructor_can_add_an_assignment_to_a_lesson(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.assignments.store', $this->course), $this->validData())
            ->assertRedirect(route('instructor.courses.show', $this->course).'#assignments');

        $assignment = Assignment::sole();
        $this->assertSame('Build a landing page', $assignment->title);
        $this->assertSame($this->lesson->id, $assignment->lesson_id);
        $this->assertSame('2027-01-15 23:59', $assignment->due_date->format('Y-m-d H:i'));
    }

    public function test_the_due_date_must_be_in_the_future(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.assignments.store', $this->course), $this->validData(['due_date' => now()->subHour()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('due_date');

        $this->assertSame(0, Assignment::count());
    }

    public function test_the_lesson_must_belong_to_the_course(): void
    {
        $otherLesson = Lesson::factory()->create();

        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.assignments.store', $this->course), $this->validData(['lesson_id' => $otherLesson->id]))
            ->assertSessionHasErrors('lesson_id');
    }

    public function test_required_fields_are_checked(): void
    {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.assignments.store', $this->course), [])
            ->assertSessionHasErrors(['lesson_id', 'title', 'description', 'due_date']);
    }

    public function test_the_add_page_preselects_the_lesson_and_needs_a_lesson_first(): void
    {
        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.assignments.create', [$this->course, 'lesson' => $this->lesson->id]))
            ->assertOk()
            ->assertSee('<option value="'.$this->lesson->id.'" selected', escape: false);

        $emptyCourse = Course::factory()->create(['instructor_id' => $this->instructor->id]);

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.assignments.create', $emptyCourse))
            ->assertRedirect(route('instructor.courses.show', $emptyCourse));
    }

    public function test_instructor_can_edit_an_assignment_and_keep_a_past_due_date(): void
    {
        $assignment = Assignment::factory()->create(['lesson_id' => $this->lesson->id, 'due_date' => now()->subDay()]);

        $this->actingAs($this->instructor)
            ->put(route('instructor.courses.assignments.update', [$this->course, $assignment]), $this->validData([
                'title' => 'New title',
                'due_date' => $assignment->due_date->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('New title', $assignment->fresh()->title);

        $this->actingAs($this->instructor)
            ->put(route('instructor.courses.assignments.update', [$this->course, $assignment]), $this->validData([
                'due_date' => now()->subWeek()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors('due_date');
    }

    public function test_deleting_an_assignment_removes_its_submissions_and_files(): void
    {
        Storage::fake('local');
        $assignment = Assignment::factory()->create(['lesson_id' => $this->lesson->id]);
        $submission = Submission::factory()->create(['assignment_id' => $assignment->id]);
        Storage::disk('local')->put($submission->file_path, 'work');

        $this->actingAs($this->instructor)
            ->delete(route('instructor.courses.assignments.destroy', [$this->course, $assignment]))
            ->assertRedirect();

        $this->assertModelMissing($assignment);
        $this->assertModelMissing($submission);
        Storage::disk('local')->assertMissing($submission->file_path);
    }

    public function test_deleting_a_lesson_removes_submitted_files_too(): void
    {
        Storage::fake('local');
        $submission = Submission::factory()->create([
            'assignment_id' => Assignment::factory()->create(['lesson_id' => $this->lesson->id])->id,
        ]);
        Storage::disk('local')->put($submission->file_path, 'work');

        $this->actingAs($this->instructor)->delete(route('instructor.courses.lessons.destroy', [$this->course, $this->lesson]));

        $this->assertModelMissing($submission);
        Storage::disk('local')->assertMissing($submission->file_path);
    }

    public function test_the_course_page_lists_assignments_with_counts(): void
    {
        $assignment = Assignment::factory()->create(['lesson_id' => $this->lesson->id, 'title' => 'Write an essay']);
        Submission::factory()->create(['assignment_id' => $assignment->id]);
        Submission::factory()->graded()->create(['assignment_id' => $assignment->id]);

        $this->actingAs($this->instructor)->get(route('instructor.courses.show', $this->course))
            ->assertOk()
            ->assertSee('Write an essay')
            ->assertSee('2 submitted')
            ->assertSee('1 to grade');
    }

    public function test_other_instructors_cannot_manage_the_assignments(): void
    {
        $other = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $assignment = Assignment::factory()->create(['lesson_id' => $this->lesson->id]);

        $this->actingAs($other)->post(route('instructor.courses.assignments.store', $this->course), $this->validData())->assertForbidden();
        $this->actingAs($other)->get(route('instructor.courses.assignments.show', [$this->course, $assignment]))->assertForbidden();
        $this->actingAs($other)->get(route('instructor.courses.assignments.edit', [$this->course, $assignment]))->assertForbidden();
        $this->actingAs($other)->delete(route('instructor.courses.assignments.destroy', [$this->course, $assignment]))->assertForbidden();

        $this->assertModelExists($assignment);
    }

    public function test_an_assignment_must_belong_to_the_course_in_the_url(): void
    {
        $otherAssignment = Assignment::factory()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.assignments.show', [$this->course, $otherAssignment]))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'lesson_id' => $this->lesson->id,
            'title' => 'Build a landing page',
            'description' => 'Build a one-page site with HTML and CSS and upload it as a ZIP file.',
            'due_date' => '2027-01-15T23:59',
            ...$overrides,
        ];
    }
}
