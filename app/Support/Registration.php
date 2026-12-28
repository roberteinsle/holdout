<?php

namespace App\Support;

use App\Models\Household;
use Illuminate\Support\Facades\DB;

/** Who may create a household: everyone (public installation) or only the very first person. */
class Registration
{
    /** Stated in the terms of use and above the button; nobody is asked for a date of birth. */
    public const MINIMUM_AGE = 16;

    private const PAUSED = 'registration_paused';

    /**
     * A public installation serves many households and has a landing page. Needs the operator's details,
     * too: nobody should register on a site without legal notice and privacy policy.
     */
    public static function isPublic(): bool
    {
        return config('holdout.open_registration') && Operator::isComplete();
    }

    /** Paused in the admin area: existing households keep working, nobody new can register. */
    public static function isPaused(): bool
    {
        return DB::table('settings')->where('key', self::PAUSED)->exists();
    }

    public static function pause(): void
    {
        DB::table('settings')->updateOrInsert(['key' => self::PAUSED], ['value' => '1']);
    }

    public static function resume(): void
    {
        DB::table('settings')->where('key', self::PAUSED)->delete();
    }

    public static function isOpenToEveryone(): bool
    {
        return self::isPublic() && ! self::isPaused();
    }

    public static function isOpen(): bool
    {
        return self::isOpenToEveryone() || ! Household::query()->exists();
    }
}
