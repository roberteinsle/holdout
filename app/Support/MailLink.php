<?php

namespace App\Support;

/**
 * Links in emails always start with APP_URL, never with the address of the request that
 * triggered the email.
 */
class MailLink
{
    /** @param array<string, mixed>|string $parameters */
    public static function to(string $route, array|string $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($route, $parameters, absolute: false);
    }
}
