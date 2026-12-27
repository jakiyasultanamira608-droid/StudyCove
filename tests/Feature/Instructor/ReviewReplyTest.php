<?php

namespace Tests\Feature\Instructor;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReviewReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private Course $course;

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->approved()->create(['title' => 'Basic PHP']);
        $this->instructor = $this->course->instructor;
        $this->review = Review::factory()->create([
            'course_id' => $this->course->id,
            'rating' => 4,
            'comment' => 'Great course, more examples please.',
        ]);
    }

    public function test_instructor_sees_reviews_of_their_own_courses_only(): void
    {
        Review::factory()->create(['comment' => 'Review of someone else']);

        $this->actingAs($this->instructor)->get(route('instructor.reviews.index'))
            ->assertOk()
            ->assertSee('Great course, more examples please.')
            ->assertSee('Basic PHP')
            ->assertDontSee('Review of someone else')
            ->assertViewHas('counts', ['unanswered' => 1, 'all' => 1]);
    }

    public function test_instructor_can_reply_and_the_student_is_notified_once(): void
    {
        $this->reply('Thank you! More examples are coming.')
            ->assertRedirect()
            ->assertSessionHas('success');

        $review = $this->review->fresh();
        $this->assertSame('Thank you! More examples are coming.', $review->instructor_reply);
        $this->assertNotNull($review->replied_at);

        $this->reply('Thank you! Five new examples were added.')->assertSessionHas('success', 'Your reply was updated.');

        $this->assertSame('Thank you! Five new examples were added.', $this->review->fresh()->instructor_reply);
        $this->assertSame(1, UserNotification::where('user_id', $this->review->user_id)
            ->where('message', 'The instructor replied to your review of "Basic PHP".')
            ->count());

        $this->get(route('courses.show', $this->course))->assertSee('Thank you! Five new examples were added.');
    }

    public function test_the_unanswered_filter_hides_reviews_with_a_reply(): void
    {
        $this->reply('Thanks!');
        Review::factory()->create(['course_id' => $this->course->id, 'comment' => 'Needs an answer']);

        $this->actingAs($this->instructor)->get(route('instructor.reviews.index', ['filter' => 'unanswered']))
            ->assertSee('Needs an answer')
            ->assertDontSee('Great course, more examples please.');
    }

    public function test_the_reply_is_required_and_limited_to_2000_characters(): void
    {
        $this->reply('')->assertSessionHasErrorsIn('reply'.$this->review->id, 'reply');
        $this->reply(str_repeat('a', 2001))->assertSessionHasErrorsIn('reply'.$this->review->id, 'reply');

        $this->assertNull($this->review->fresh()->instructor_reply);
    }

    public function test_other_instructors_and_students_cannot_reply(): void
    {
        $other = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs($other)->put(route('instructor.reviews.reply', $this->review), ['reply' => 'Not mine'])->assertForbidden();
        $this->actingAs($this->review->user)->put(route('instructor.reviews.reply', $this->review), ['reply' => 'Me'])->assertForbidden();

        $this->assertNull($this->review->fresh()->instructor_reply);
    }

    private function reply(string $text): TestResponse
    {
        return $this->actingAs($this->instructor)->put(route('instructor.reviews.reply', $this->review), ['reply' => $text]);
    }
}
