<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Second email, once the address is confirmed: thanks, and what happens next. */
class InvitationRequestReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @param string $operator passed in, because the worker does not know the environment's operator details */
    public function __construct(public string $name, public string $operator) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Thank you for your request'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation-request-received');
    }
}
