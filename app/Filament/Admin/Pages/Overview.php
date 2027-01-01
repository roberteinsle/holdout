<?php

namespace App\Filament\Admin\Pages;

use App\Enums\RegistrationMode;
use App\Filament\Admin\Support\AdminLog;
use App\Support\Registration;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/** Start page of the admin area: numbers and who can register. */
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
            Action::make('registration')
                ->label(__('Change registration'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->visible(fn (): bool => Registration::isPublic())
                ->modalDescription(__('Existing households keep working and can still invite people. Invitations you have already sent stay valid.'))
                ->modalSubmitActionLabel(__('Save'))
                ->fillForm(fn (): array => ['mode' => Registration::mode()])
                ->schema([
                    Radio::make('mode')
                        ->label(__('Who can create a household?'))
                        ->options(RegistrationMode::class)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    Registration::setMode($data['mode']);
                    AdminLog::write("registration: {$data['mode']->value}");
                    Notification::make()->title(__('Saved.'))->success()->send();
                    // The numbers below are a separate component; reload so they match.
                    $this->redirect(static::getUrl());
                }),
        ];
    }
}
