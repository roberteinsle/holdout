<?php

namespace App\Mail;

use App\Models\InvitationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** First email after asking for an invitation: does this address belong to the person? */
class ConfirmInvitationRequestMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Please confirm your email address'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.confirm-invitation-request', with: [
            'days' => InvitationRequest::CONFIRMATION_DAYS,
        ]);
    }
}
