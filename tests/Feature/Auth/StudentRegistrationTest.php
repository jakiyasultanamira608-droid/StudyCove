<?php

namespace Tests\Feature\Auth;

use App\Mail\RegistrationCodeMail;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_registering_emails_a_code_and_does_not_create_the_account_yet(): void
    {
        $response = $this->register();

        $response->assertRedirect(route('register.verify'));
        Mail::assertQueued(RegistrationCodeMail::class, fn (RegistrationCodeMail $mail): bool => $mail->hasTo('rahim@example.com'));
        $this->assertDatabaseMissing('users', ['email' => 'rahim@example.com']);
    }

    public function test_correct_code_creates_a_verified_student_and_signs_them_in(): void
    {
        $this->register();

        $response = $this->post(route('register.verify.store'), ['code' => $this->sentCode()]);

        $response->assertRedirect(route('dashboard'));
        $user = User::where('email', 'rahim@example.com')->firstOrFail();
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_is_rejected_and_counts_the_attempt(): void
    {
        $this->register();
        $wrongCode = $this->sentCode() === '111111' ? '222222' : '111111';

        $response = $this->post(route('register.verify.store'), ['code' => $wrongCode]);

        $response->assertSessionHasErrors(['code' => 'That code is not correct. You have 4 attempts left.']);
        $this->assertGuest();
    }

    public function test_code_stops_working_after_five_wrong_attempts(): void
    {
        $this->register();
        $correctCode = $this->sentCode();
        $wrongCode = $correctCode === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $attempt) {
            $this->post(route('register.verify.store'), ['code' => $wrongCode]);
        }

        $response = $this->post(route('register.verify.store'), ['code' => $correctCode]);

        $response->assertSessionHasErrors(['code' => 'Too many wrong codes. Please ask for a new code.']);
        $this->assertDatabaseMissing('users', ['email' => 'rahim@example.com']);
    }

    public function test_code_expires_after_ten_minutes(): void
    {
        $this->register();
        $code = $this->sentCode();

        $this->travel(11)->minutes();

        $response = $this->post(route('register.verify.store'), ['code' => $code]);

        $response->assertSessionHasErrors(['code' => 'This code has expired. Please ask for a new code.']);
        $this->assertDatabaseMissing('users', ['email' => 'rahim@example.com']);
    }

    public function test_new_code_can_be_sent_only_after_the_cooldown(): void
    {
        $this->register();

        $this->post(route('register.resend'))->assertSessionHasErrors('code');
        Mail::assertQueuedCount(1);

        $this->travel(61)->seconds();

        $this->post(route('register.resend'))->assertSessionHasNoErrors();
        Mail::assertQueuedCount(2);
    }

    public function test_email_that_is_already_registered_is_rejected(): void
    {
        User::factory()->create(['email' => 'rahim@example.com']);

        $this->register()->assertSessionHasErrors('email');

        Mail::assertNothingQueued();
    }

    public function test_verify_page_needs_a_pending_registration(): void
    {
        $this->get(route('register.verify'))->assertRedirect(route('register'));
    }

    private function register(): TestResponse
    {
        return $this->post(route('register.store'), [
            'full_name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);
    }

    private function sentCode(): string
    {
        $code = null;

        Mail::assertQueued(RegistrationCodeMail::class, function (RegistrationCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        return $code;
    }
}
