<?php

namespace Tests;

use App\Enums\RegistrationMode;
use App\Support\Registration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A public installation where anyone can register. */
    protected function openRegistration(): void
    {
        $this->makePublic();
        Registration::setMode(RegistrationMode::Open);
    }

    /** A public installation needs the operator's details, too. Nothing chosen yet: by invitation only. */
    protected function makePublic(): void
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
