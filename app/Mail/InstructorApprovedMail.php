<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InstructorApprovedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fullName,
        public string $setPasswordUrl,
        public int $linkLifetimeMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You are approved to teach on StudyCove',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.instructor-approved',
        );
    }
}
