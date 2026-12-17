<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_to_a_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this->post(route('password.email'), ['email' => $user->email]);

        $response->assertSessionHas('success', $this->sentMessage($user->email));
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        Notification::fake();

        $response = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

        $response->assertSessionHas('success', $this->sentMessage('nobody@example.com'));
        Notification::assertNothingSent();
    }

    private function sentMessage(string $email): string
    {
        return 'A password reset link has been sent to '.$email.'. If it does not arrive in a few minutes, check your spam folder and make sure this is the email you registered with.';
    }

    public function test_password_can_be_reset_with_a_valid_token_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        $reset = fn (string $password) => $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $reset('brand-new-password')->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));

        $reset('another-password')->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }
}
