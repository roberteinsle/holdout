<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->description(fn ($record) => $record->email)
                    ->searchable(),
                TextColumn::make('role')
                    ->label(__('Role'))
                    ->badge(),
            ])
            ->searchPlaceholder(__('Name'))
            ->defaultSort('name')
            ->paginated(false)
            ->recordActions([
                Action::make('makeOwner')
                    ->label(__('Make owner'))
                    ->icon(Heroicon::OutlinedKey)
                    ->authorize('promote')
                    ->requiresConfirmation()
                    ->modalDescription(__('Owners can invite and remove people, including you, and delete the household.'))
                    ->action(function (User $record): void {
                        $record->role = Role::Owner;
                        $record->save();

                        Notification::make()->title(__('Saved.'))->success()->send();
                    }),
                DeleteAction::make()->label(__('Remove')),
            ]);
    }
}
