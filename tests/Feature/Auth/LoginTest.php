<?php

namespace Tests\Feature\Auth;

use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
    }

    public function test_student_is_sent_to_the_student_dashboard_after_signing_in(): void
    {
        $student = User::factory()->create();

        $response = $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($student);
        $this->get(route('dashboard'))->assertRedirect(route('student.dashboard'));
    }

    public function test_approved_instructor_can_sign_in(): void
    {
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->post(route('login.store'), ['email' => $instructor->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($instructor);
        $this->get(route('dashboard'))->assertRedirect(route('instructor.dashboard'));
    }

    public function test_admin_is_sent_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);

        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $student = User::factory()->create();

        $response = $this->from(route('login'))->post(route('login.store'), ['email' => $student->email, 'password' => 'wrong-password']);

        $response->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $student = User::factory()->inactive()->create();

        $response = $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);

        $response->assertSessionHasErrors(['email' => 'Your account has been deactivated. Please contact the administrator.']);
        $this->assertGuest();
    }

    public function test_instructor_waiting_for_approval_cannot_sign_in(): void
    {
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory()->pending())->create();

        $response = $this->post(route('login.store'), ['email' => $instructor->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_signed_in_user_is_logged_out_after_being_deactivated(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student);
        $student->update(['is_active' => false]);

        $response = $this->get(route('profile.edit'));

        $response->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_sign_in_is_locked_after_five_failed_attempts(): void
    {
        $student = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['email' => $student->email, 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_user_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_signed_in_user_is_redirected_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect(route('dashboard'));
    }
}
