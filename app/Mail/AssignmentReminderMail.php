<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AssignmentReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fullName,
        public string $assignmentTitle,
        public string $courseTitle,
        public string $dueDate,
        public string $lessonUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reminder: "'.$this->assignmentTitle.'" is due soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.assignment-reminder',
        );
    }
}
