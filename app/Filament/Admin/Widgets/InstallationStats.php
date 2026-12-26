<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Household;
use App\Models\User;
use App\Support\Registration;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InstallationStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        [$state, $explanation, $icon] = match (true) {
            Registration::isOpenToEveryone() => [__('Open to everyone'), __('Anyone can create a household.'), Heroicon::OutlinedCheckCircle],
            Registration::isPublic() => [__('Paused'), __('Nobody new can create a household.'), Heroicon::OutlinedPause],
            default => [__('Off'), __('Turned off in the server settings, or details about the operator are missing.'), Heroicon::OutlinedNoSymbol],
        };

        return [
            Stat::make(__('Registration'), $state)->description($explanation)->descriptionIcon($icon),
            Stat::make(__('Households'), Household::query()->count())
                ->description(__('Blocked: :count', ['count' => Household::query()->whereNotNull('blocked_at')->count()])),
            Stat::make(__('Accounts'), User::query()->count())
                ->description(__('Not confirmed: :unconfirmed. Blocked: :blocked', [
                    'unconfirmed' => User::query()->whereNull('email_verified_at')->count(),
                    'blocked' => User::query()->whereNotNull('blocked_at')->count(),
                ])),
        ];
    }
}
