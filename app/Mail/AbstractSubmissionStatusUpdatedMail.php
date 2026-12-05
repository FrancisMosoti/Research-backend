<?php

namespace App\Mail;

use App\Models\AbstractSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AbstractSubmissionStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public AbstractSubmission $submission)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Abstract status update - '.$this->submission->reference_number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.abstract-submission-status-updated',
        );
    }
}
