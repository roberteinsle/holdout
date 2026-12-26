<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Support\AdminLog;
use App\Support\Registration;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/** Start page of the admin area: numbers and the switch for registration. */
class Overview extends Dashboard
{
    public static function getNavigationLabel(): string
    {
        return __('Overview');
    }

    public function getTitle(): string
    {
        return __('Administration');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pauseRegistration')
                ->label(__('Pause registration'))
                ->icon(Heroicon::OutlinedPause)
                ->visible(fn (): bool => Registration::isOpenToEveryone())
                ->requiresConfirmation()
                ->modalDescription(__('Nobody new can create a household until you open registration again. Existing households keep working and can still invite people.'))
                ->action(function (): void {
                    Registration::pause();
                    $this->done('registration paused');
                }),
            Action::make('openRegistration')
                ->label(__('Open registration'))
                ->icon(Heroicon::OutlinedPlay)
                ->visible(fn (): bool => Registration::isPublic() && Registration::isPaused())
                ->requiresConfirmation()
                ->modalDescription(__('Anyone can create an account and a household.'))
                ->action(function (): void {
                    Registration::resume();
                    $this->done('registration opened');
                }),
        ];
    }

    private function done(string $what): void
    {
        AdminLog::write($what);
        Notification::make()->title(__('Saved.'))->success()->send();
        // The numbers below are a separate component; reload so they match.
        $this->redirect(static::getUrl());
    }
}
