<?php

namespace App\Support;

/**
 * Who runs this installation, for the legal notice and the privacy policy. The
 * details come from the environment only, never from the code.
 */
class Operator
{
    /** Without these, the legal pages would be incomplete, so registration stays closed. */
    private const REQUIRED = ['name', 'address', 'email', 'hosting', 'mail_provider'];

    public static function isComplete(): bool
    {
        foreach (self::REQUIRED as $key) {
            if (blank(config("holdout.operator.{$key}"))) {
                return false;
            }
        }

        return true;
    }

    public static function get(string $key): ?string
    {
        $value = config("holdout.operator.{$key}");

        return blank($value) ? null : (string) $value;
    }

    /** @return list<string> the lines of the address ("Street 1|12345 Town") */
    public static function addressLines(): array
    {
        return array_values(array_filter(array_map('trim', explode('|', (string) self::get('address')))));
    }
}
