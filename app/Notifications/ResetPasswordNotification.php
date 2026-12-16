<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Queued password reset link (FR-03). The link is valid for 60 minutes and works once.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Reset your StudyCove password')
            ->greeting('Hello!')
            ->line('We received a request to reset the password for your StudyCove account.')
            ->action('Reset password', $url)
            ->line("This link expires in {$minutes} minutes and can be used once.")
            ->line('If you did not ask to reset your password, you can ignore this email.');
    }
}
