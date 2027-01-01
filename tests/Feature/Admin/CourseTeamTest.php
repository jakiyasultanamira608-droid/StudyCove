<?php

namespace Tests\Feature\Admin;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTeamTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Course $course;

    private User $creator;

    private User $coInstructor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->course = Course::factory()->approved()->create(['title' => 'Laravel Basics']);
        $this->creator = $this->course->instructor;
        $this->coInstructor = User::factory()->instructor()->has(InstructorProfile::factory())->create(['full_name' => 'Nusrat Jahan']);
    }

    public function test_admin_can_add_an_instructor_who_is_notified(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.courses.show', $this->course))
            ->assertOk()
            ->assertSee('Teaching team')
            ->assertSee('<option value="'.$this->coInstructor->id.'"', false);

        $this->actingAs($this->admin)
            ->post(route('admin.courses.instructors.store', $this->course), ['instructor_id' => $this->coInstructor->id])
            ->assertRedirect(route('admin.courses.show', $this->course))
            ->assertSessionHas('success');

        $this->assertTrue($this->course->isTaughtBy($this->coInstructor));
        $this->assertTrue($this->course->isTaughtBy($this->creator));
        $this->assertTrue(UserNotification::where('user_id', $this->coInstructor->id)
            ->where('message', 'You were added to the teaching team of "Laravel Basics".')
            ->exists());
    }

    public function test_only_approved_active_instructors_can_be_added_once(): void
    {
        $pending = User::factory()->instructor()->has(InstructorProfile::factory()->pending())->create();
        $inactive = User::factory()->instructor()->inactive()->has(InstructorProfile::factory())->create();
        $student = User::factory()->create();

        foreach ([$pending, $inactive, $student, $this->creator] as $user) {
            $this->actingAs($this->admin)
                ->post(route('admin.courses.instructors.store', $this->course), ['instructor_id' => $user->id])
                ->assertSessionHasErrorsIn('team', 'team');
        }

        $this->actingAs($this->admin)
            ->post(route('admin.courses.instructors.store', $this->course), ['instructor_id' => ''])
            ->assertSessionHasErrorsIn('team', 'instructor_id');

        $this->assertSame([$this->creator->id], $this->course->instructors()->pluck('users.id')->all());
    }

    public function test_every_instructor_on_the_team_has_the_same_access(): void
    {
        $this->course->instructors()->attach($this->coInstructor);
        $lesson = Lesson::factory()->create(['course_id' => $this->course->id]);
        $assignment = Assignment::factory()->create(['lesson_id' => $lesson->id]);
        $submission = Submission::factory()->create(['assignment_id' => $assignment->id]);
        $review = Review::factory()->create(['course_id' => $this->course->id]);

        $this->actingAs($this->coInstructor);

        $this->get(route('instructor.courses.index'))->assertSee('Laravel Basics');
        $this->get(route('instructor.courses.show', $this->course))->assertOk()->assertSee('Taught together with '.$this->creator->full_name);
        $this->get(route('instructor.courses.edit', $this->course))->assertOk();

        $this->post(route('instructor.courses.lessons.store', $this->course), ['title' => 'Routing', 'content' => 'How routes work.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $this->course->lessons()->count());

        $this->get(route('instructor.courses.assignments.show', [$this->course, $assignment]))->assertOk();
        $this->get(route('submissions.file', $submission))->assertStatus(404); // Allowed; the fake file simply does not exist.
        $this->put(route('instructor.submissions.grade', $submission), ['grade' => '90'])->assertSessionHasNoErrors();
        $this->put(route('instructor.reviews.reply', $review), ['reply' => 'Thank you for the feedback!'])->assertSessionHasNoErrors();

        $this->assertSame('90.00', $submission->fresh()->grade);
        $this->assertSame('Thank you for the feedback!', $review->fresh()->instructor_reply);
        $this->get(route('instructor.submissions.index', ['filter' => 'graded']))->assertSee($assignment->title);
        $this->get(route('instructor.reviews.index'))->assertSee('Thank you for the feedback!');
    }

    public function test_an_assigned_instructor_can_delete_the_course_like_its_creator(): void
    {
        $this->course->instructors()->attach($this->coInstructor);

        $this->actingAs($this->coInstructor)
            ->delete(route('instructor.courses.destroy', $this->course))
            ->assertRedirect(route('instructor.courses.index'));

        $this->assertModelMissing($this->course);
    }

    public function test_instructors_outside_the_team_have_no_access(): void
    {
        $this->actingAs($this->coInstructor);

        $this->get(route('instructor.courses.show', $this->course))->assertForbidden();
        $this->get(route('instructor.courses.edit', $this->course))->assertForbidden();
        $this->post(route('instructor.courses.lessons.store', $this->course), ['title' => 'Routing', 'content' => 'x'])->assertForbidden();
        $this->get(route('instructor.courses.index'))->assertDontSee('Laravel Basics');
    }

    public function test_admin_can_remove_an_instructor_but_not_the_last_one(): void
    {
        $this->course->instructors()->attach($this->coInstructor);

        $this->actingAs($this->admin)
            ->delete(route('admin.courses.instructors.destroy', [$this->course, $this->creator]))
            ->assertRedirect(route('admin.courses.show', $this->course));

        $this->assertFalse($this->course->isTaughtBy($this->creator));
        $this->assertTrue(UserNotification::where('user_id', $this->creator->id)
            ->where('message', 'You were removed from the teaching team of "Laravel Basics".')
            ->exists());
        $this->actingAs($this->creator)->get(route('instructor.courses.show', $this->course))->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('admin.courses.instructors.destroy', [$this->course, $this->coInstructor]))
            ->assertSessionHasErrorsIn('team', 'team');

        $this->assertTrue($this->course->isTaughtBy($this->coInstructor));
    }

    public function test_the_whole_team_is_notified_about_the_course(): void
    {
        $this->course->instructors()->attach($this->coInstructor);
        $student = User::factory()->create(['full_name' => 'Ayesha Rahman']);
        $freeCourse = $this->course;
        $freeCourse->update(['price' => 0]);

        $this->actingAs($student)->post(route('courses.enroll', $freeCourse));

        foreach ([$this->creator, $this->coInstructor] as $instructor) {
            $this->assertTrue(UserNotification::where('user_id', $instructor->id)
                ->where('message', 'Ayesha Rahman enrolled in "Laravel Basics".')
                ->exists(), $instructor->full_name.' was not told about the enrolment.');
        }
    }

    public function test_the_catalogue_shows_and_finds_every_instructor(): void
    {
        $this->course->instructors()->attach($this->coInstructor);
        $this->creator->update(['full_name' => 'Rahim Uddin']);

        $this->get(route('courses.show', $this->course))
            ->assertSee('Your instructors')
            ->assertSee('Rahim Uddin')
            ->assertSee('Nusrat Jahan');

        $this->get(route('courses.index', ['q' => 'Nusrat']))->assertSee('Laravel Basics');
        $this->get(route('courses.index'))->assertSee('Nusrat Jahan and Rahim Uddin');
    }

    public function test_only_admins_manage_the_team(): void
    {
        $this->actingAs($this->creator)
            ->post(route('admin.courses.instructors.store', $this->course), ['instructor_id' => $this->coInstructor->id])
            ->assertForbidden();

        $this->assertFalse($this->course->isTaughtBy($this->coInstructor));
    }
}
