<?php

namespace App\Support;

use Filament\Notifications\Notification;

/** Sensitive steps need a recent sign-in (every way of signing in sets auth.password_confirmed_at). */
class RecentSignIn
{
    public static function exists(): bool
    {
        return time() - (int) session('auth.password_confirmed_at', 0) <= (int) config('auth.password_timeout', 10800);
    }

    public static function askForIt(): void
    {
        Notification::make()
            ->title(__('For your security, please sign in again first.'))
            ->body(__('Sign out and sign in again, then try once more.'))
            ->warning()
            ->persistent()
            ->send();
    }
}
