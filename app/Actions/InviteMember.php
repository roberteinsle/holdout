<?php

namespace App\Actions;

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Support\MailLink;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteMember
{
    /** Invitations go to addresses nobody has confirmed, so each household can only send a few. */
    public const PER_DAY = 20;

    /**
     * Invite someone to the inviter's household. Inviting the same address again
     * renews the link and the 7-day expiry.
     */
    public function __invoke(User $inviter, string $email, ?string $name = null): Invitation
    {
        abort_unless($inviter->isOwner(), 403);

        $email = mb_strtolower(trim($email));

        // Accounts in other households are not mentioned: that would reveal who uses the app.
        if ($inviter->household->users()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('This person is already in your household.'),
            ]);
        }

        if (! RateLimiter::attempt('invitations:'.$inviter->household_id, self::PER_DAY, fn (): bool => true, 86400)) {
            throw ValidationException::withMessages([
                'email' => __('You have sent many invitations today. Please try again tomorrow.'),
            ]);
        }

        $plain = Str::random(64);

        $invitation = $inviter->household->invitations()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => Role::Member,
                'invited_by' => $inviter->id,
                'token_hash' => hash('sha256', $plain),
                'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
            ],
        );

        Mail::to($email)->queue(
            (new InvitationMail($invitation, MailLink::to('invitations.show', $plain)))
                ->locale(app()->getLocale())
        );

        return $invitation;
    }
}
