<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private Lesson $lesson;

    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->student = User::factory()->create();
        $this->course = Course::factory()->approved()->create();
        $this->lesson = Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => 1]);
        $this->assignment = Assignment::factory()->create(['lesson_id' => $this->lesson->id, 'title' => 'Landing page', 'due_date' => now()->addDays(3)]);
        Enrollment::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    public function test_a_student_can_submit_a_file(): void
    {
        $this->submit(UploadedFile::fake()->create('My Report.pdf', 200, 'application/pdf'))
            ->assertRedirect(route('courses.lessons.show', [$this->course, $this->lesson]).'#assignment-'.$this->assignment->id)
            ->assertSessionHas('success');

        $submission = Submission::sole();
        $this->assertSame($this->student->id, $submission->user_id);
        $this->assertStringStartsWith('submissions/', $submission->file_path);
        $this->assertSame('my-report.pdf', $submission->fileName());
        Storage::disk('local')->assertExists($submission->file_path);
    }

    public function test_the_file_can_be_replaced_before_the_due_date(): void
    {
        $this->submit(UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'));
        $firstPath = Submission::sole()->file_path;

        $this->submit(UploadedFile::fake()->create('second.docx', 10))->assertSessionHas('success');

        $submission = Submission::sole();
        $this->assertSame('second.docx', $submission->fileName());
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($submission->file_path);
    }

    public function test_submissions_are_not_accepted_after_the_due_date(): void
    {
        $this->assignment->update(['due_date' => now()->subMinute()]);

        $this->submit(UploadedFile::fake()->create('late.pdf', 10, 'application/pdf'))
            ->assertSessionHasErrorsIn('submit'.$this->assignment->id, 'file');

        $this->assertSame(0, Submission::count());
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_a_graded_submission_cannot_be_replaced(): void
    {
        $graded = Submission::factory()->graded()->create(['assignment_id' => $this->assignment->id, 'user_id' => $this->student->id]);

        $this->submit(UploadedFile::fake()->create('again.pdf', 10, 'application/pdf'))
            ->assertSessionHasErrorsIn('submit'.$this->assignment->id, 'file');

        $this->assertSame($graded->file_path, $graded->fresh()->file_path);
    }

    public function test_only_allowed_file_types_up_to_10_mb_are_accepted(): void
    {
        $this->submit(UploadedFile::fake()->create('virus.exe', 10))->assertSessionHasErrorsIn('submit'.$this->assignment->id, 'file');
        $this->submit(UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'))->assertSessionHasErrorsIn('submit'.$this->assignment->id, 'file');
        $this->submit(null)->assertSessionHasErrorsIn('submit'.$this->assignment->id, 'file');

        $this->assertSame(0, Submission::count());
    }

    public function test_students_without_full_access_cannot_submit(): void
    {
        $pendingStudent = User::factory()->create();
        Enrollment::factory()->pending()->create(['user_id' => $pendingStudent->id, 'course_id' => $this->course->id]);
        $outsider = User::factory()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        foreach ([$pendingStudent, $outsider, $instructor] as $user) {
            $this->actingAs($user)
                ->post(route('assignments.submit', $this->assignment), ['file' => UploadedFile::fake()->create('work.pdf', 10, 'application/pdf')])
                ->assertForbidden();
        }

        $this->assertSame(0, Submission::count());
    }

    public function test_the_lesson_page_shows_the_assignment_and_later_the_grade(): void
    {
        $this->actingAs($this->student)->get(route('courses.lessons.show', [$this->course, $this->lesson]))
            ->assertOk()
            ->assertSee('Landing page')
            ->assertSee(route('assignments.submit', $this->assignment));

        Submission::factory()->graded(91.5)->create([
            'assignment_id' => $this->assignment->id,
            'user_id' => $this->student->id,
            'feedback' => 'Lovely layout, add alt text.',
        ]);

        $this->actingAs($this->student)->get(route('courses.lessons.show', [$this->course, $this->lesson]))
            ->assertSee('91.5')
            ->assertSee('Lovely layout, add alt text.')
            ->assertDontSee(route('assignments.submit', $this->assignment));
    }

    public function test_only_the_student_and_the_course_instructor_can_download_the_file(): void
    {
        $submission = Submission::factory()->create(['assignment_id' => $this->assignment->id, 'user_id' => $this->student->id]);
        Storage::disk('local')->put($submission->file_path, 'my work');
        $otherStudent = User::factory()->create();
        $otherInstructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs($this->student)->get(route('submissions.file', $submission))->assertOk()->assertDownload('my-work.pdf');
        $this->actingAs($this->course->instructor)->get(route('submissions.file', $submission))->assertOk();
        $this->actingAs($otherStudent)->get(route('submissions.file', $submission))->assertForbidden();
        $this->actingAs($otherInstructor)->get(route('submissions.file', $submission))->assertForbidden();
    }

    public function test_the_assignments_page_lists_assignments_with_their_status(): void
    {
        Assignment::factory()->create(['lesson_id' => $this->lesson->id, 'title' => 'Old essay', 'due_date' => now()->subDay()]);
        $graded = Assignment::factory()->create(['lesson_id' => $this->lesson->id, 'title' => 'Graded quiz sheet', 'due_date' => now()->addDays(5)]);
        Submission::factory()->graded(78)->create(['assignment_id' => $graded->id, 'user_id' => $this->student->id]);
        Assignment::factory()->create(['title' => 'Not my course']);

        $this->actingAs($this->student)->get(route('student.assignments.index'))
            ->assertOk()
            ->assertSeeInOrder(['Landing page', 'Graded quiz sheet', 'Old essay'])
            ->assertSee('To do')
            ->assertSee('Missed')
            ->assertSee('78 / 100')
            ->assertDontSee('Not my course');
    }

    private function submit(?UploadedFile $file): TestResponse
    {
        return $this->actingAs($this->student)->post(route('assignments.submit', $this->assignment), array_filter(['file' => $file]));
    }
}
