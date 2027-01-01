<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The admin said yes: the link to create an account and a household. */
class RegistrationInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your invitation to :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.registration-invitation', with: [
            'days' => Invitation::LIFETIME_DAYS,
        ]);
    }
}
