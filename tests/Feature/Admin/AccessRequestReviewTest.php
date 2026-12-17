<?php

namespace Tests\Feature\Admin;

use App\Mail\AccessRequestDeniedMail;
use App\Mail\InstructorInvitationMail;
use App\Models\InstructorAccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccessRequestReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_pending_requests(): void
    {
        InstructorAccessRequest::factory()->create(['email' => 'teacher@example.com']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.access-requests.index'))
            ->assertOk()
            ->assertSee('teacher@example.com');
    }

    public function test_approving_emails_a_link_and_a_code_that_work(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $accessRequest = InstructorAccessRequest::factory()->create(['email' => 'teacher@example.com']);

        $this->actingAs($admin)->post(route('admin.access-requests.approve', $accessRequest))->assertSessionHas('success');

        $accessRequest->refresh();
        $this->assertSame(InstructorAccessRequest::STATUS_APPROVED, $accessRequest->status);
        $this->assertSame($admin->id, $accessRequest->decided_by);
        $this->assertNotNull($accessRequest->decided_at);
        $this->assertTrue($accessRequest->expires_at->between(now()->addHours(23), now()->addHours(25)));

        Mail::assertQueued(InstructorInvitationMail::class, function (InstructorInvitationMail $mail) use ($accessRequest): bool {
            $token = basename($mail->invitationUrl);

            return $mail->hasTo('teacher@example.com')
                && Hash::check($mail->code, $accessRequest->code_hash)
                && InstructorAccessRequest::hashToken($token) === $accessRequest->access_token;
        });
    }

    public function test_denying_records_the_decision_and_emails_the_guest(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $accessRequest = InstructorAccessRequest::factory()->create(['email' => 'teacher@example.com']);

        $this->actingAs($admin)->post(route('admin.access-requests.deny', $accessRequest));

        $this->assertSame(InstructorAccessRequest::STATUS_DENIED, $accessRequest->fresh()->status);
        $this->assertSame($admin->id, $accessRequest->fresh()->decided_by);
        Mail::assertQueued(AccessRequestDeniedMail::class, fn (AccessRequestDeniedMail $mail): bool => $mail->hasTo('teacher@example.com'));
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        Mail::fake();
        $accessRequest = InstructorAccessRequest::factory()->denied()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.access-requests.approve', $accessRequest))
            ->assertSessionHasErrors('request');

        $this->assertSame(InstructorAccessRequest::STATUS_DENIED, $accessRequest->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_only_admins_can_review_requests(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.access-requests.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.access-requests.approve', $accessRequest))->assertForbidden();
    }
}
