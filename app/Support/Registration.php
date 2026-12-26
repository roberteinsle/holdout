<?php

namespace App\Support;

use App\Models\Household;

/** Who may create a household: everyone (open registration) or only the very first person. */
class Registration
{
    public static function isOpenToEveryone(): bool
    {
        return (bool) config('holdout.open_registration');
    }

    public static function isOpen(): bool
    {
        return self::isOpenToEveryone() || ! Household::query()->exists();
    }
}
