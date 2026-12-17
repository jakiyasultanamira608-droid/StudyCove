<?php

namespace Tests\Feature\Instructor;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $this->course = Course::factory()->create(['instructor_id' => $this->instructor->id]);
    }

    public function test_lessons_are_added_at_the_end_with_a_private_attachment(): void
    {
        Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => 1]);

        $this->actingAs($this->instructor)->post(route('instructor.courses.lessons.store', $this->course), [
            'title' => 'Routing',
            'content' => 'How routes work.',
            'video_url' => 'https://www.youtube.com/watch?v=abc',
            'attachment' => UploadedFile::fake()->create('Routing Slides.pdf', 500, 'application/pdf'),
        ])->assertRedirect(route('instructor.courses.show', $this->course));

        $lesson = Lesson::where('title', 'Routing')->firstOrFail();
        $this->assertSame(2, $lesson->display_order);
        $this->assertSame('routing-slides.pdf', $lesson->attachmentName());
        Storage::disk('local')->assertExists($lesson->attachment);
    }

    public function test_invalid_lesson_details_are_rejected(): void
    {
        $this->actingAs($this->instructor)->post(route('instructor.courses.lessons.store', $this->course), [
            'title' => '',
            'content' => '',
            'video_url' => 'javascript:alert(1)',
            'attachment' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors(['title', 'content', 'video_url', 'attachment']);
    }

    public function test_attachment_larger_than_100_megabytes_is_rejected(): void
    {
        $this->actingAs($this->instructor)->post(route('instructor.courses.lessons.store', $this->course), [
            'title' => 'Big video',
            'content' => 'Too big.',
            'attachment' => UploadedFile::fake()->create('video.mp4', 102401, 'video/mp4'),
        ])->assertSessionHasErrors('attachment');
    }

    public function test_lesson_can_be_edited_and_its_file_replaced(): void
    {
        $oldFile = UploadedFile::fake()->create('old.pdf', 10, 'application/pdf')->store('lesson-attachments/old', 'local');
        $lesson = Lesson::factory()->create(['course_id' => $this->course->id, 'attachment' => $oldFile]);

        $this->actingAs($this->instructor)->put(route('instructor.courses.lessons.update', [$this->course, $lesson]), [
            'title' => 'Updated title',
            'content' => 'Updated content.',
            'attachment' => UploadedFile::fake()->create('new.docx', 10),
        ])->assertSessionHasNoErrors();

        $lesson->refresh();
        $this->assertSame('Updated title', $lesson->title);
        $this->assertSame('new.docx', $lesson->attachmentName());
        Storage::disk('local')->assertMissing($oldFile);
    }

    public function test_deleting_a_lesson_closes_the_gap_in_the_order(): void
    {
        [$first, $second, $third] = collect([1, 2, 3])->map(fn (int $position) => Lesson::factory()->create([
            'course_id' => $this->course->id,
            'display_order' => $position,
        ]))->all();

        $this->actingAs($this->instructor)->delete(route('instructor.courses.lessons.destroy', [$this->course, $second]));

        $this->assertModelMissing($second);
        $this->assertSame(1, $first->fresh()->display_order);
        $this->assertSame(2, $third->fresh()->display_order);
    }

    public function test_lessons_can_be_moved_up_and_down(): void
    {
        $first = Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => 1]);
        $second = Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => 2]);

        $this->actingAs($this->instructor)->post(route('instructor.courses.lessons.move', [$this->course, $second]), ['direction' => 'up']);

        $this->assertSame(2, $first->fresh()->display_order);
        $this->assertSame(1, $second->fresh()->display_order);

        // Moving the first lesson further up changes nothing.
        $this->actingAs($this->instructor)->post(route('instructor.courses.lessons.move', [$this->course, $second]), ['direction' => 'up']);
        $this->assertSame(1, $second->fresh()->display_order);
    }

    public function test_lesson_must_belong_to_the_course_in_the_url(): void
    {
        $otherCourse = Course::factory()->create(['instructor_id' => $this->instructor->id]);
        $otherLesson = Lesson::factory()->create(['course_id' => $otherCourse->id]);

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.lessons.edit', [$this->course, $otherLesson]))
            ->assertNotFound();
    }

    public function test_instructor_cannot_manage_lessons_of_another_instructors_course(): void
    {
        $othersCourse = Course::factory()->create();
        $othersLesson = Lesson::factory()->create(['course_id' => $othersCourse->id]);

        $this->actingAs($this->instructor)->get(route('instructor.courses.lessons.create', $othersCourse))->assertForbidden();
        $this->actingAs($this->instructor)->delete(route('instructor.courses.lessons.destroy', [$othersCourse, $othersLesson]))->assertForbidden();
        $this->assertModelExists($othersLesson);
    }

    public function test_lesson_attachment_is_private(): void
    {
        $file = UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')->store('lesson-attachments/x', 'local');
        $lesson = Lesson::factory()->create(['course_id' => $this->course->id, 'attachment' => $file]);

        $this->actingAs($this->instructor)->get(route('lessons.attachment', $lesson))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('lessons.attachment', $lesson))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('lessons.attachment', $lesson))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('lessons.attachment', $lesson))->assertRedirect(route('login'));
    }
}
