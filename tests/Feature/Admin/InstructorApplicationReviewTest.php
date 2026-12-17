<?php

namespace Tests\Feature\Admin;

use App\Mail\ApplicationRejectedMail;
use App\Mail\InstructorApprovedMail;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstructorApplicationReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_the_application_and_can_download_the_cv(): void
    {
        $application = $this->pendingApplication();

        $this->actingAs($this->admin)->get(route('admin.applications.index'))->assertOk()->assertSee($application->user->full_name);
        $this->actingAs($this->admin)->get(route('admin.applications.show', $application))->assertOk()->assertSee($application->qualification);
        $this->actingAs($this->admin)->get(route('admin.applications.cv', $application))->assertOk()->assertDownload();
    }

    public function test_approved_instructor_sets_their_own_password_and_can_sign_in(): void
    {
        $application = $this->pendingApplication();
        $instructor = $application->user;

        $this->actingAs($this->admin)->post(route('admin.applications.approve', $application))
            ->assertRedirect(route('admin.applications.index'));

        $this->assertSame(InstructorProfile::STATUS_APPROVED, $application->fresh()->status);
        $this->assertNotNull($application->fresh()->approved_at);

        $setPasswordUrl = null;
        Mail::assertQueued(InstructorApprovedMail::class, function (InstructorApprovedMail $mail) use ($instructor, &$setPasswordUrl): bool {
            $setPasswordUrl = $mail->setPasswordUrl;

            return $mail->hasTo($instructor->email);
        });

        $token = basename(parse_url($setPasswordUrl, PHP_URL_PATH));
        $this->post(route('logout'));
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $instructor->email,
            'password' => 'my-own-password',
            'password_confirmation' => 'my-own-password',
        ])->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $instructor->email, 'password' => 'my-own-password']);
        $this->assertAuthenticatedAs($instructor);
    }

    public function test_rejected_application_is_archived_and_the_account_removed(): void
    {
        $application = $this->pendingApplication();
        $applicant = $application->user;

        $this->actingAs($this->admin)->post(route('admin.applications.reject', $application))
            ->assertRedirect(route('admin.applications.index'));

        $this->assertModelMissing($applicant);
        $this->assertModelMissing($application);
        $this->assertDatabaseHas('rejected_applications', [
            'email' => $applicant->email,
            'full_name' => $applicant->full_name,
            'qualification' => $application->qualification,
            'cv_file' => $application->cv_file,
            'rejected_by' => $this->admin->id,
        ]);
        Storage::disk('local')->assertExists($application->cv_file);
        Mail::assertQueued(ApplicationRejectedMail::class, fn (ApplicationRejectedMail $mail): bool => $mail->hasTo($applicant->email));

        $this->actingAs($this->admin)->get(route('admin.applications.index', ['view' => 'rejected']))->assertOk()->assertSee($applicant->email);
    }

    public function test_an_approved_application_cannot_be_rejected(): void
    {
        $application = InstructorProfile::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.applications.reject', $application))
            ->assertSessionHasErrors('application');

        $this->assertModelExists($application);
    }

    public function test_only_admins_can_see_applications_and_cvs(): void
    {
        $application = $this->pendingApplication();
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('admin.applications.show', $application))->assertForbidden();
        $this->actingAs($student)->get(route('admin.applications.cv', $application))->assertForbidden();
    }

    private function pendingApplication(): InstructorProfile
    {
        return InstructorProfile::factory()->pending()->create([
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf')->store('instructor-cvs', 'local'),
        ]);
    }
}
