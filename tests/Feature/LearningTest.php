<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    /** @var array<int, Lesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();
        $this->course = Course::factory()->approved()->create(['price' => 1000]);
        $this->lessons = collect([1, 2, 3, 4])->map(fn (int $position) => Lesson::factory()->create([
            'course_id' => $this->course->id,
            'title' => "Lesson number {$position}",
            'display_order' => $position,
        ]))->all();
    }

    public function test_active_student_can_open_every_lesson(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);

        foreach ($this->lessons as $lesson) {
            $this->actingAs($this->student)->get($this->lessonUrl($lesson))->assertOk()->assertSee($lesson->title);
        }
    }

    public function test_pending_student_can_open_only_the_first_two_lessons(): void
    {
        $this->enroll(Enrollment::STATUS_PENDING);

        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[0]))->assertOk();
        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[1]))->assertOk();
        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[2]))
            ->assertRedirect(route('courses.show', $this->course))
            ->assertSessionHas('warning');
    }

    public function test_preview_follows_the_lesson_order_not_the_id(): void
    {
        $this->enroll(Enrollment::STATUS_PENDING);
        $this->lessons[3]->update(['display_order' => 0]);

        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[3]))->assertOk();
        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[1]))->assertRedirect(route('courses.show', $this->course));
    }

    public function test_student_without_enrollment_cannot_open_lessons(): void
    {
        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[0]))->assertForbidden();
    }

    public function test_locked_lesson_files_are_refused(): void
    {
        Storage::fake('local');
        $this->enroll(Enrollment::STATUS_PENDING);
        $file = UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')->store('lesson-attachments/a', 'local');
        $this->lessons[0]->update(['attachment' => $file]);
        $this->lessons[3]->update(['attachment' => $file]);

        $this->actingAs($this->student)->get(route('lessons.attachment', $this->lessons[0]))->assertOk();
        $this->actingAs($this->student)->get(route('lessons.attachment', $this->lessons[3]))->assertForbidden();
    }

    public function test_marking_lessons_complete_updates_progress(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);

        $this->actingAs($this->student)
            ->post(route('courses.lessons.complete', [$this->course, $this->lessons[0]]), ['completed' => 1])
            ->assertRedirect($this->lessonUrl($this->lessons[1]));

        $this->assertSame(25, app(LessonProgressService::class)->percentageFor($this->student, $this->course));

        $this->actingAs($this->student)->post(route('courses.lessons.complete', [$this->course, $this->lessons[0]]), ['completed' => 0]);
        $this->assertSame(0, app(LessonProgressService::class)->percentageFor($this->student, $this->course));
    }

    public function test_locked_lesson_cannot_be_marked_complete(): void
    {
        $this->enroll(Enrollment::STATUS_PENDING);

        $this->actingAs($this->student)
            ->post(route('courses.lessons.complete', [$this->course, $this->lessons[3]]), ['completed' => 1])
            ->assertForbidden();

        $this->assertDatabaseCount('lesson_progress', 0);
    }

    public function test_learn_continues_at_the_first_unfinished_lesson(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);
        app(LessonProgressService::class)->setCompleted($this->student, $this->lessons[0], true);

        $this->actingAs($this->student)->get(route('courses.learn', $this->course))
            ->assertRedirect($this->lessonUrl($this->lessons[1]));
    }

    public function test_instructor_sees_student_progress_on_the_course_page(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);
        app(LessonProgressService::class)->setCompleted($this->student, $this->lessons[0], true);
        app(LessonProgressService::class)->setCompleted($this->student, $this->lessons[1], true);

        $this->actingAs($this->course->instructor)->get(route('instructor.courses.show', $this->course))
            ->assertOk()
            ->assertSee($this->student->full_name)
            ->assertSee('50%');
    }

    public function test_lesson_must_belong_to_the_course_in_the_url(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);
        $otherLesson = Lesson::factory()->create();

        $this->actingAs($this->student)->get(route('courses.lessons.show', [$this->course, $otherLesson]))->assertNotFound();
    }

    public function test_youtube_links_are_embedded(): void
    {
        $this->enroll(Enrollment::STATUS_ACTIVE);
        $this->lessons[0]->update(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);

        $this->actingAs($this->student)->get($this->lessonUrl($this->lessons[0]))
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', escape: false);
    }

    private function enroll(string $status): void
    {
        Enrollment::factory()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => $status,
        ]);
    }

    private function lessonUrl(Lesson $lesson): string
    {
        return route('courses.lessons.show', [$this->course, $lesson]);
    }
}
