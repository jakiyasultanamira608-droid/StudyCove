<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LessonProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    /** @var Collection<int, Lesson> */
    private Collection $lessons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['full_name' => 'Efat Jahan']);
        $this->course = Course::factory()->approved()->create(['title' => 'Basic PHP']);
        $this->lessons = collect([1, 2])->map(fn (int $order) => Lesson::factory()->create(['course_id' => $this->course->id, 'display_order' => $order]));
        Enrollment::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    public function test_a_student_must_complete_every_lesson_before_reviewing(): void
    {
        app(LessonProgressService::class)->setCompleted($this->student, $this->lessons[0], true);

        $this->actingAs($this->student)->get(route('courses.show', $this->course))
            ->assertSee('Complete every lesson to review this course.')
            ->assertDontSee(route('reviews.save', $this->course));

        $this->review(['rating' => 5])->assertForbidden();
        $this->assertSame(0, Review::count());
    }

    public function test_a_student_who_completed_the_course_can_review_it(): void
    {
        $this->completeCourse();

        $this->actingAs($this->student)->get(route('courses.show', $this->course))
            ->assertSee('You finished this course. How was it?')
            ->assertSee(route('reviews.save', $this->course));

        $this->review(['rating' => 4, 'comment' => 'Clear lessons and good examples.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review = Review::sole();
        $this->assertSame(4, $review->rating);
        $this->assertSame('Clear lessons and good examples.', $review->comment);

        $this->assertTrue(UserNotification::where('user_id', $this->course->instructor_id)
            ->where('message', 'Efat Jahan rated "Basic PHP" 4 stars.')
            ->exists());

        $this->get(route('courses.show', $this->course))
            ->assertSee('Clear lessons and good examples.')
            ->assertSee('4.0');
    }

    public function test_the_review_can_be_edited_later_and_stays_one_review(): void
    {
        $this->completeCourse();
        $this->review(['rating' => 3, 'comment' => 'Okay.']);

        $this->review(['rating' => 5, 'comment' => ''])->assertSessionHas('success', 'Your review was updated.');

        $review = Review::sole();
        $this->assertSame(5, $review->rating);
        $this->assertNull($review->comment);
        $this->assertSame(1, UserNotification::where('user_id', $this->course->instructor_id)->count());
    }

    public function test_the_rating_must_be_1_to_5_and_the_comment_at_most_2000_characters(): void
    {
        $this->completeCourse();

        foreach ([[], ['rating' => 0], ['rating' => 6], ['rating' => 'five']] as $data) {
            $this->review($data)->assertSessionHasErrorsIn('review', 'rating');
        }

        $this->review(['rating' => 5, 'comment' => str_repeat('a', 2001)])->assertSessionHasErrorsIn('review', 'comment');
        $this->assertSame(0, Review::count());
    }

    public function test_students_without_full_access_and_other_roles_cannot_review(): void
    {
        $pending = User::factory()->create();
        Enrollment::factory()->pending()->create(['user_id' => $pending->id, 'course_id' => $this->course->id]);
        $this->lessons->each(fn (Lesson $lesson) => app(LessonProgressService::class)->setCompleted($pending, $lesson, true));

        $outsider = User::factory()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $admin = User::factory()->admin()->create();

        foreach ([$pending, $outsider, $instructor, $admin] as $user) {
            $this->actingAs($user)->put(route('reviews.save', $this->course), ['rating' => 5])->assertForbidden();
        }

        $this->assertSame(0, Review::count());
    }

    public function test_the_last_lesson_invites_the_student_to_rate_the_course(): void
    {
        $this->completeCourse();

        $this->actingAs($this->student)->get(route('courses.lessons.show', [$this->course, $this->lessons[1]]))
            ->assertSee('Rate this course');
    }

    private function completeCourse(): void
    {
        $this->lessons->each(fn (Lesson $lesson) => app(LessonProgressService::class)->setCompleted($this->student, $lesson, true));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function review(array $data): TestResponse
    {
        return $this->actingAs($this->student)->put(route('reviews.save', $this->course), $data);
    }
}
