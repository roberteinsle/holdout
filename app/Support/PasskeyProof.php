<?php

namespace App\Support;

use App\Models\User;

/**
 * The admin area needs a passkey: an email link or a code is enough for the app, not for /verwaltung.
 * Set by signing in or confirming with a passkey, valid in this session only and as long as a recent sign-in.
 */
class PasskeyProof
{
    private const KEY = 'passkey_proof';

    public static function give(User $user): void
    {
        session([self::KEY => ['user' => $user->getKey(), 'at' => time()]]);
    }

    public static function has(User $user): bool
    {
        $proof = session(self::KEY);

        return is_array($proof)
            && $proof['user'] === $user->getKey()
            && time() - $proof['at'] <= (int) config('auth.password_timeout', 10800);
    }
}
