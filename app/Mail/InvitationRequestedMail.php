<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the admin about a new request. Only the name: everything else stays in the admin area, where it is
 * deleted on time.
 */
class InvitationRequestedMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':name asks for an invitation', ['name' => $this->name]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation-requested');
    }
}
