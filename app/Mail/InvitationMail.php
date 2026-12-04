<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $acceptUrl;

    public function __construct(public Invitation $invitation)
    {
        $frontendUrl = rtrim((string) config('services.frontend.url'), '/');
        $this->acceptUrl = $frontendUrl.'/invite/accept/'.rawurlencode($invitation->token);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You are invited to join',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitation',
        );
    }
}
