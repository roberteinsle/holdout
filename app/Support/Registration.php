<?php

namespace App\Support;

use App\Models\Household;

/** Who may create a household: everyone (open registration) or only the very first person. */
class Registration
{
    /** Needs the operator's details, too: nobody should register on a site without legal notice and privacy policy. */
    public static function isOpenToEveryone(): bool
    {
        return config('holdout.open_registration') && Operator::isComplete();
    }

    public static function isOpen(): bool
    {
        return self::isOpenToEveryone() || ! Household::query()->exists();
    }
}
