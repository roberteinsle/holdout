<?php

namespace App\Filament\Admin\Support;

use App\Models\Household;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Block and unblock, the same for households and accounts. Never for the admin's own. */
class BlockActions
{
    /** @return array<Action> */
    public static function make(string $description): array
    {
        return [
            Action::make('block')
                ->label(__('Block'))
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('gray')
                ->visible(fn (Household|User $record): bool => $record->blocked_at === null && ! self::isOwn($record))
                ->requiresConfirmation()
                ->modalHeading(fn (Household|User $record): string => __('Block :name?', ['name' => $record->name]))
                ->modalDescription($description)
                ->action(fn (Household|User $record) => self::set($record, true)),
            Action::make('unblock')
                ->label(__('Unblock'))
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('gray')
                ->visible(fn (Household|User $record): bool => $record->blocked_at !== null)
                ->requiresConfirmation()
                ->action(fn (Household|User $record) => self::set($record, false)),
        ];
    }

    public static function isOwn(Household|User $record): bool
    {
        return $record instanceof User ? $record->is(auth()->user()) : $record->getKey() === auth()->user()->household_id;
    }

    private static function set(Household|User $record, bool $blocked): void
    {
        $record->forceFill(['blocked_at' => $blocked ? now() : null])->save();
        AdminLog::write($blocked ? 'blocked' : 'unblocked', $record);
        Notification::make()->title(__('Saved.'))->success()->send();
    }
}
