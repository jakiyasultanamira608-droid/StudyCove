<?php

namespace Tests\Feature;

use App\Http\Controllers\InstructorInvitationController;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InstructorApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_application_creates_a_pending_instructor_who_cannot_sign_in(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved()->create(['email' => 'teacher@example.com']);

        $response = $this->submit($accessRequest);

        $response->assertRedirect(route('instructor.application.submitted'));
        $instructor = User::where('email', 'teacher@example.com')->firstOrFail();
        $this->assertSame(UserRole::Instructor, $instructor->role);
        $this->assertSame('01712345678', $instructor->phone);
        $this->assertSame(InstructorProfile::STATUS_PENDING, $instructor->instructorProfile->status);
        Storage::disk('local')->assertExists($instructor->instructorProfile->cv_file);
        $this->assertTrue($accessRequest->fresh()->is_used);
        $this->assertFalse($instructor->canUseApp());
    }

    public function test_invitation_cannot_be_used_twice(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved()->create();
        $this->submit($accessRequest);

        $this->withSession([InstructorInvitationController::SESSION_KEY => $accessRequest->id])
            ->get(route('instructor.application.create'))
            ->assertRedirect(route('instructor.code'));
    }

    public function test_invalid_application_is_rejected(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved()->create();

        $response = $this->submit($accessRequest, [
            'phone' => '12345',
            'years_experience' => -1,
            'bio' => '',
            'cv' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $response->assertSessionHasErrors(['phone', 'years_experience', 'bio', 'cv']);
        $this->assertDatabaseMissing('users', ['email' => $accessRequest->email]);
    }

    public function test_cv_larger_than_five_megabytes_is_rejected(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved()->create();

        $this->submit($accessRequest, ['cv' => UploadedFile::fake()->create('cv.pdf', 5121, 'application/pdf')])
            ->assertSessionHasErrors('cv');
    }

    public function test_the_email_cannot_be_changed_on_the_form(): void
    {
        $accessRequest = InstructorAccessRequest::factory()->approved()->create(['email' => 'teacher@example.com']);

        $this->submit($accessRequest, ['email' => 'someone-else@example.com']);

        $this->assertDatabaseHas('users', ['email' => 'teacher@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'someone-else@example.com']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function submit(InstructorAccessRequest $accessRequest, array $overrides = []): TestResponse
    {
        return $this->withSession([InstructorInvitationController::SESSION_KEY => $accessRequest->id])
            ->post(route('instructor.application.store'), array_merge([
                'full_name' => 'Nusrat Jahan',
                'phone' => '01712345678',
                'qualification' => 'MSc in Computer Science',
                'institution' => 'University of Dhaka',
                'skills' => 'Laravel, MySQL',
                'years_experience' => 5,
                'bio' => 'I teach web development.',
                'cv' => UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf'),
            ], $overrides));
    }
}
