<?php

namespace App\Filament\Admin\Resources\Households;

use App\Actions\DeleteHousehold;
use App\Filament\Admin\Resources\Households\Pages\ListHouseholds;
use App\Filament\Admin\Support\AdminLog;
use App\Filament\Admin\Support\BlockActions;
use App\Models\Household;
use App\Support\RecentSignIn;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** All households: name, number of accounts and state. Their supply is deliberately not shown. */
class HouseholdResource extends Resource
{
    protected static ?string $model = Household::class;

    protected static ?string $slug = 'households';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('Household');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Households');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->description(fn (Household $record): string => __('Accounts: :count', ['count' => $record->users_count]))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('state')
                    ->label(__('Status'))
                    ->state(fn (Household $record): string => $record->blocked_at === null ? __('Active') : __('Blocked'))
                    ->icon(fn (Household $record): Heroicon => $record->blocked_at === null ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedNoSymbol)
                    ->color(fn (Household $record): string => $record->blocked_at === null ? 'success' : 'danger')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label(__('Created'))
                    ->isoDate('L')
                    ->sortable()
                    ->visibleFrom('md'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('blocked_at')->label(__('Blocked'))->nullable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...BlockActions::make(__('Everyone in this household is signed out and cannot sign in until you unblock it. Nothing is deleted.')),
                    self::deleteAction(),
                ]),
            ]);
    }

    private static function deleteAction(): Action
    {
        return Action::make('deleteHousehold')
            ->label(__('Delete household'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (Household $record): bool => ! BlockActions::isOwn($record))
            ->requiresConfirmation()
            ->modalDescription(__('The whole supply, the history, all photos and the accounts of everyone in the household are deleted right away. This cannot be undone.'))
            ->schema([
                TextInput::make('confirmation')
                    ->label(fn (Household $record): string => __('Type the household name to confirm: :name', ['name' => $record->name]))
                    ->required()
                    ->autocomplete(false)
                    ->in(fn (Household $record): array => [$record->name])
                    ->validationMessages(['in' => __('This is not the name of the household.')]),
            ])
            ->action(function (Household $record, DeleteHousehold $deleteHousehold): void {
                if (! RecentSignIn::exists()) {
                    RecentSignIn::askForIt();

                    return;
                }

                $deleteHousehold($record);
                AdminLog::write('deleted', $record);
                Notification::make()->title(__('Household deleted.'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListHouseholds::route('/')];
    }
}
