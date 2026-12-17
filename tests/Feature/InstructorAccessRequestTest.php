<?php

namespace Tests\Feature;

use App\Models\InstructorAccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_page_is_shown_to_guests(): void
    {
        $this->get(route('instructor.apply'))->assertOk()->assertSee('Request to teach');
    }

    public function test_guest_can_request_to_teach(): void
    {
        $response = $this->post(route('instructor.apply.store'), ['email' => 'Teacher@Example.com']);

        $response->assertRedirect(route('instructor.apply'))->assertSessionHas('success');
        $this->assertDatabaseHas('instructor_access_requests', [
            'email' => 'teacher@example.com',
            'status' => InstructorAccessRequest::STATUS_PENDING,
        ]);
    }

    public function test_email_of_an_existing_user_cannot_request(): void
    {
        User::factory()->create(['email' => 'teacher@example.com']);

        $this->post(route('instructor.apply.store'), ['email' => 'teacher@example.com'])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('instructor_access_requests', 0);
    }

    public function test_email_with_a_pending_request_cannot_request_again(): void
    {
        InstructorAccessRequest::factory()->create(['email' => 'teacher@example.com']);

        $this->post(route('instructor.apply.store'), ['email' => 'teacher@example.com'])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('instructor_access_requests', 1);
    }

    public function test_email_with_an_unused_invitation_cannot_request_again(): void
    {
        InstructorAccessRequest::factory()->approved()->create(['email' => 'teacher@example.com']);

        $this->post(route('instructor.apply.store'), ['email' => 'teacher@example.com'])->assertSessionHasErrors('email');
    }

    public function test_email_with_a_denied_request_can_request_again(): void
    {
        InstructorAccessRequest::factory()->denied()->create(['email' => 'teacher@example.com']);

        $this->post(route('instructor.apply.store'), ['email' => 'teacher@example.com'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('instructor_access_requests', 2);
    }
}
