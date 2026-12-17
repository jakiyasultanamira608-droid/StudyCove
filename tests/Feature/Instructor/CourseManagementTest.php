<?php

namespace Tests\Feature\Instructor;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
    }

    public function test_instructor_creates_a_pending_course_with_a_code_and_thumbnail(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->instructor)->post(route('instructor.courses.store'), [
            'title' => 'Laravel for Beginners',
            'description' => 'Learn Laravel step by step.',
            'category_id' => $category->id,
            'price' => 1500,
            'thumbnail' => UploadedFile::fake()->image('cover.jpg', 1280, 720),
        ]);

        $course = Course::firstOrFail();
        $response->assertRedirect(route('instructor.courses.show', $course));
        $this->assertSame(Course::STATUS_PENDING, $course->status);
        $this->assertSame($this->instructor->id, $course->instructor_id);
        $this->assertSame('SC'.str_pad((string) $course->id, 3, '0', STR_PAD_LEFT), $course->course_code);
        Storage::disk('public')->assertExists($course->thumbnail);
    }

    public function test_free_course_is_allowed_but_negative_price_is_not(): void
    {
        $category = Category::factory()->create();
        $details = ['title' => 'Free course', 'description' => 'Free.', 'category_id' => $category->id];

        $this->actingAs($this->instructor)->post(route('instructor.courses.store'), [...$details, 'price' => 0])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->instructor)->post(route('instructor.courses.store'), [...$details, 'price' => -5])
            ->assertSessionHasErrors('price');
    }

    public function test_invalid_course_details_are_rejected(): void
    {
        $this->actingAs($this->instructor)->post(route('instructor.courses.store'), [
            'title' => '',
            'description' => '',
            'category_id' => 999,
            'price' => 'abc',
            'thumbnail' => UploadedFile::fake()->create('cover.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['title', 'description', 'category_id', 'price', 'thumbnail']);
    }

    public function test_saving_a_rejected_course_resubmits_it_for_review(): void
    {
        $course = Course::factory()->rejected()->create(['instructor_id' => $this->instructor->id]);

        $this->actingAs($this->instructor)->put(route('instructor.courses.update', $course), [
            'title' => 'Better title',
            'description' => $course->description,
            'category_id' => $course->category_id,
            'price' => 900,
        ])->assertSessionHas('success', 'Changes saved. The course has been sent for review again.');

        $course->refresh();
        $this->assertSame('Better title', $course->title);
        $this->assertSame(Course::STATUS_PENDING, $course->status);
        $this->assertNull($course->rejection_reason);
    }

    public function test_editing_an_approved_course_keeps_it_approved(): void
    {
        $course = Course::factory()->approved()->create(['instructor_id' => $this->instructor->id]);

        $this->actingAs($this->instructor)->put(route('instructor.courses.update', $course), [
            'title' => 'New title',
            'description' => $course->description,
            'category_id' => $course->category_id,
            'price' => $course->price,
        ]);

        $this->assertSame(Course::STATUS_APPROVED, $course->fresh()->status);
    }

    public function test_deleting_a_course_removes_its_lessons_and_files(): void
    {
        $course = Course::factory()->create([
            'instructor_id' => $this->instructor->id,
            'thumbnail' => UploadedFile::fake()->image('cover.jpg')->store('course-thumbnails', 'public'),
        ]);
        $attachment = UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')->store('lesson-attachments/abc', 'local');
        $lesson = Lesson::factory()->create(['course_id' => $course->id, 'attachment' => $attachment]);

        $this->actingAs($this->instructor)->delete(route('instructor.courses.destroy', $course))
            ->assertRedirect(route('instructor.courses.index'));

        $this->assertModelMissing($course);
        $this->assertModelMissing($lesson);
        Storage::disk('public')->assertMissing($course->thumbnail);
        Storage::disk('local')->assertMissing($attachment);
    }

    public function test_course_with_enrollments_cannot_be_deleted(): void
    {
        $course = Course::factory()->approved()->create(['instructor_id' => $this->instructor->id, 'price' => 0]);
        Enrollment::create(['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'status' => 'active']);

        $this->actingAs($this->instructor)->delete(route('instructor.courses.destroy', $course))
            ->assertSessionHasErrors('course');

        $this->assertModelExists($course);
    }

    public function test_instructor_cannot_see_or_change_another_instructors_course(): void
    {
        $othersCourse = Course::factory()->create();

        $this->actingAs($this->instructor)->get(route('instructor.courses.show', $othersCourse))->assertForbidden();
        $this->actingAs($this->instructor)->get(route('instructor.courses.edit', $othersCourse))->assertForbidden();
        $this->actingAs($this->instructor)->delete(route('instructor.courses.destroy', $othersCourse))->assertForbidden();
        $this->assertModelExists($othersCourse);
    }

    public function test_my_courses_lists_only_my_own_courses(): void
    {
        Course::factory()->create(['instructor_id' => $this->instructor->id, 'title' => 'My Own Course']);
        Course::factory()->create(['title' => 'Someone Else Course']);

        $this->actingAs($this->instructor)->get(route('instructor.courses.index'))
            ->assertOk()
            ->assertSee('My Own Course')
            ->assertDontSee('Someone Else Course');
    }

    public function test_students_cannot_create_courses(): void
    {
        $this->actingAs(User::factory()->create())->get(route('instructor.courses.create'))->assertForbidden();
    }
}
