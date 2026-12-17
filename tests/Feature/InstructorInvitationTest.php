<?php

namespace Tests\Feature;

use App\Models\InstructorAccessRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_link_shows_the_code_form(): void
    {
        InstructorAccessRequest::factory()->approved('abc-token')->create(['email' => 'teacher@example.com']);

        $this->get(route('instructor.invitation.show', 'abc-token'))
            ->assertOk()
            ->assertSee('teacher@example.com');
    }

    public function test_unknown_or_expired_link_is_refused(): void
    {
        InstructorAccessRequest::factory()->approved('old-token')->create(['expires_at' => now()->subMinute()]);

        $this->get(route('instructor.invitation.show', 'nope'))->assertRedirect(route('instructor.apply'));
        $this->get(route('instructor.invitation.show', 'old-token'))->assertRedirect(route('instructor.apply'));
    }

    public function test_correct_code_from_the_link_opens_the_application_form(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved('abc-token', '654321')->create();

        $response = $this->post(route('instructor.invitation.verify', 'abc-token'), ['code' => '654321']);

        $response->assertRedirect(route('instructor.application.create'));
        $this->assertSame(InstructorAccessRequest::METHOD_LINK, $accessRequest->fresh()->method);
        $this->get(route('instructor.application.create'))->assertOk()->assertSee($accessRequest->email);
    }

    public function test_correct_email_and_code_open_the_application_form(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved(code: '654321')->create(['email' => 'teacher@example.com']);

        $response = $this->post(route('instructor.code.verify'), ['email' => 'teacher@example.com', 'code' => '654321']);

        $response->assertRedirect(route('instructor.application.create'));
        $this->assertSame(InstructorAccessRequest::METHOD_CODE, $accessRequest->fresh()->method);
    }

    public function test_wrong_code_counts_an_attempt(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved('abc-token', '654321')->create();

        $response = $this->post(route('instructor.invitation.verify', 'abc-token'), ['code' => '111111']);

        $response->assertSessionHasErrors(['code' => 'That code is not correct. You have 4 attempts left.']);
        $this->assertSame(1, $accessRequest->fresh()->attempts);
    }

    public function test_invitation_locks_after_five_wrong_codes(): void
    {
        InstructorAccessRequest::factory()->approved('abc-token', '654321')->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('instructor.invitation.verify', 'abc-token'), ['code' => '111111']);
        }

        $this->post(route('instructor.invitation.verify', 'abc-token'), ['code' => '654321'])->assertSessionHasErrors('code');
        $this->get(route('instructor.application.create'))->assertRedirect(route('instructor.code'));
    }

    public function test_expired_invitation_code_is_refused(): void
    {
        InstructorAccessRequest::factory()->approved('abc-token', '654321')->create();

        $this->travel(InstructorAccessRequest::INVITATION_LIFETIME_HOURS + 1)->hours();

        $this->post(route('instructor.invitation.verify', 'abc-token'), ['code' => '654321'])
            ->assertSessionHasErrors('code');
    }

    public function test_application_form_needs_a_verified_invitation(): void
    {
        $this->get(route('instructor.application.create'))->assertRedirect(route('instructor.code'));
    }
}
