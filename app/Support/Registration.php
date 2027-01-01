<?php

namespace App\Support;

use App\Enums\RegistrationMode;
use App\Models\Household;
use Illuminate\Support\Facades\DB;

/**
 * Who may create a household: on a public installation as chosen in the admin area (everyone, people with an
 * invitation from the admin, or nobody new), otherwise only the very first person.
 */
class Registration
{
    /** Stated in the terms of use and above the button; nobody is asked for a date of birth. */
    public const MINIMUM_AGE = 16;

    private const SETTING = 'registration';

    /**
     * A public installation serves many households and has a landing page. Needs the operator's details,
     * too: nobody should register on a site without legal notice and privacy policy.
     */
    public static function isPublic(): bool
    {
        return config('holdout.open_registration') && Operator::isComplete();
    }

    /** Chosen in the admin area. By invitation only until someone decides otherwise. */
    public static function mode(): RegistrationMode
    {
        $saved = DB::table('settings')->where('key', self::SETTING)->value('value');

        return RegistrationMode::tryFrom((string) $saved) ?? RegistrationMode::Invitation;
    }

    public static function setMode(RegistrationMode $mode): void
    {
        DB::table('settings')->updateOrInsert(['key' => self::SETTING], ['value' => $mode->value]);
    }

    public static function isOpenToEveryone(): bool
    {
        return self::isPublic() && self::mode() === RegistrationMode::Open;
    }

    /** Visitors can ask for an invitation. Needs an admin: nobody else could answer. */
    public static function takesRequests(): bool
    {
        return self::isPublic() && self::mode() === RegistrationMode::Invitation && config('holdout.admin_emails') !== [];
    }

    public static function isOpen(): bool
    {
        return self::isOpenToEveryone() || ! Household::query()->exists();
    }
}
