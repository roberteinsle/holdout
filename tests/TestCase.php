<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Open registration needs the operator's details, too. */
    protected function openRegistration(): void
    {
        config([
            'holdout.open_registration' => true,
            'holdout.operator' => [
                'name' => 'Example Operator',
                'address' => 'Example Street 1|12345 Example Town',
                'email' => 'operator@example.com',
                'hosting' => 'Example Hosting, Germany',
                'mail_provider' => 'Example Mail, Germany',
            ],
        ]);
    }
}
