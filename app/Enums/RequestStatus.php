<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Where a request for an invitation stands. */
enum RequestStatus implements HasColor, HasIcon, HasLabel
{
    /** Not shown to the admin. */
    case Unconfirmed;
    case Open;
    case Invited;
    case Expired;
    case Rejected;

    public function getLabel(): string
    {
        return match ($this) {
            self::Unconfirmed => __('Not confirmed'),
            self::Open => __('New'),
            self::Invited => __('Invited'),
            self::Expired => __('Invitation expired'),
            self::Rejected => __('Declined'),
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Open => Heroicon::OutlinedInbox,
            self::Invited => Heroicon::OutlinedPaperAirplane,
            self::Unconfirmed, self::Expired => Heroicon::OutlinedClock,
            self::Rejected => Heroicon::OutlinedNoSymbol,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Invited => 'success',
            self::Unconfirmed, self::Expired, self::Rejected => 'gray',
        };
    }
}
