<?php

namespace App\Actions;

use App\Mail\RegistrationInvitationMail;
use App\Models\InvitationRequest;
use App\Support\MailLink;
use Illuminate\Support\Facades\Mail;

/** Send (or send again) the link to create an account, in the language the person used when asking. */
class SendRegistrationInvitation
{
    public function __invoke(InvitationRequest $request): void
    {
        $token = $request->invite();

        Mail::to($request->email)->queue(
            (new RegistrationInvitationMail($request->first_name, MailLink::to('register.invited', $token)))
                ->locale($request->locale)
        );
    }
}
