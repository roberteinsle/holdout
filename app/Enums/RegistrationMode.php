<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** Who may create a household on a public installation. Chosen in the admin area. */
enum RegistrationMode: string implements HasDescription, HasLabel
{
    case Open = 'open';
    case Invitation = 'invitation';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => __('Open to everyone'),
            self::Invitation => __('By invitation only'),
            self::Closed => __('Closed'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Open => __('Anyone can create an account and a household.'),
            self::Invitation => __('People ask for an invitation. You decide who gets one.'),
            self::Closed => __('Nobody new can create a household.'),
        };
    }
}
