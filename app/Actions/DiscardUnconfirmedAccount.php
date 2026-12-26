<?php

namespace App\Actions;

use App\Models\User;

/**
 * Remove an account whose email address was never confirmed, with the household
 * it created. Nobody has ever signed in to it, so there is no data to lose.
 */
class DiscardUnconfirmedAccount
{
    public function __invoke(User $user): bool
    {
        if ($user->email_verified_at !== null) {
            return false;
        }

        $household = $user->household;
        $user->delete();

        if ($household !== null && ! $household->users()->exists()) {
            $household->delete();
        }

        return true;
    }
}
