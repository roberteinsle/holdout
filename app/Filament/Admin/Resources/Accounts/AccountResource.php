<?php

namespace App\Filament\Admin\Resources\Accounts;

use App\Actions\DeleteHousehold;
use App\Filament\Admin\Resources\Accounts\Pages\ListAccounts;
use App\Filament\Admin\Support\AdminLog;
use App\Filament\Admin\Support\BlockActions;
use App\Models\User;
use App\Support\RecentSignIn;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Everyone with an account, across all households. */
class AccountResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('Account');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Accounts');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('household'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    // Long addresses break, so status and actions stay in view on a phone.
                    ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                    ->wrap(),
                TextColumn::make('state')
                    ->label(__('Status'))
                    ->state(fn (User $record): string => match (true) {
                        $record->isBlocked() => __('Blocked'),
                        $record->email_verified_at === null => __('Not confirmed'),
                        default => __('Active'),
                    })
                    ->icon(fn (User $record): Heroicon => match (true) {
                        $record->isBlocked() => Heroicon::OutlinedNoSymbol,
                        $record->email_verified_at === null => Heroicon::OutlinedClock,
                        default => Heroicon::OutlinedCheckCircle,
                    })
                    ->color(fn (User $record): string => match (true) {
                        $record->isBlocked() => 'danger',
                        $record->email_verified_at === null => 'gray',
                        default => 'success',
                    })
                    ->badge(),
                TextColumn::make('household.name')
                    ->label(__('Household'))
                    ->description(fn (User $record): string => $record->role->getLabel())
                    ->searchable()
                    ->visibleFrom('md'),
                TextColumn::make('created_at')
                    ->label(__('Created'))
                    ->isoDate('L')
                    ->sortable()
                    ->visibleFrom('md'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('email_verified_at')->label(__('Confirmed'))->nullable(),
                TernaryFilter::make('blocked_at')->label(__('Blocked'))->nullable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...BlockActions::make(__('This person is signed out and cannot sign in until you unblock them. Nothing is deleted.')),
                    self::deleteAction(),
                ]),
            ]);
    }

    private static function deleteAction(): Action
    {
        return Action::make('deleteAccount')
            ->label(__('Delete account'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (User $record): bool => ! BlockActions::isOwn($record))
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->isAloneInHousehold()
                ? __('This person is alone in their household, so the household and its supply are deleted, too. This cannot be undone.')
                : __('The account and its sign-in methods are deleted right away. The supply stays with the household. This cannot be undone.'))
            ->action(function (User $record, DeleteHousehold $deleteHousehold): void {
                if (! RecentSignIn::exists()) {
                    RecentSignIn::askForIt();

                    return;
                }

                if ($record->isLastOwnerWithOthers()) {
                    Notification::make()
                        ->title(__('This is the only owner of the household.'))
                        ->body(__('Someone else must become an owner first. Or delete the whole household.'))
                        ->danger()
                        ->send();

                    return;
                }

                $record->isAloneInHousehold() ? $deleteHousehold($record->household) : $record->delete();
                AdminLog::write('deleted', $record);
                Notification::make()->title(__('Account deleted.'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListAccounts::route('/')];
    }
}
