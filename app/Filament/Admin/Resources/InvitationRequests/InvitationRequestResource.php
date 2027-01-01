<?php

namespace App\Filament\Admin\Resources\InvitationRequests;

use App\Actions\SendRegistrationInvitation;
use App\Console\Commands\Cleanup;
use App\Enums\RequestStatus;
use App\Filament\Admin\Resources\InvitationRequests\Pages\ListInvitationRequests;
use App\Filament\Admin\Support\AdminLog;
use App\Models\Invitation;
use App\Models\InvitationRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** People who asked for an invitation. They get an account only after "Send invitation". */
class InvitationRequestResource extends Resource
{
    protected static ?string $model = InvitationRequest::class;

    protected static ?string $slug = 'requests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('Request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Requests');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** Unconfirmed requests stay hidden: nobody knows yet whether the address is real. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->confirmed();
    }

    public static function getNavigationBadge(): ?string
    {
        return ((string) InvitationRequest::query()->unanswered()->count()) ?: null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return __('New');
    }

    public static function table(Table $table): Table
    {
        return $table
            // One card per request: on a phone, everything stands below each other.
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')
                            ->state(fn (InvitationRequest $record): string => $record->name())
                            ->searchable(['first_name', 'last_name', 'email'])
                            ->weight(FontWeight::SemiBold)
                            ->wrap(),
                        TextColumn::make('email')->color('gray')->extraAttributes(['style' => 'overflow-wrap: anywhere'])->wrap(),
                        TextColumn::make('phone')->color('gray'),
                    ]),
                    TextColumn::make('message')
                        ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                        ->wrap(),
                    Stack::make([
                        TextColumn::make('status')
                            ->state(fn (InvitationRequest $record): RequestStatus => $record->status())
                            ->badge(),
                        TextColumn::make('created_at')
                            ->label(__('Received'))
                            ->isoDate('L')
                            ->color('gray'),
                    ])->space(1)->grow(false),
                ])->from('lg'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('No requests'))
            ->emptyStateDescription(__('When someone asks for an invitation, you get an email and the request appears here.'))
            ->recordActions([
                self::sendAction(),
                self::declineAction(),
                self::deleteAction(),
            ]);
    }

    /** The dialogs repeat what the person wrote, so nobody decides about the wrong request. */
    private static function sendAction(): Action
    {
        return Action::make('sendInvitation')
            ->label(fn (InvitationRequest $record): string => $record->expires_at === null ? __('Send invitation') : __('Resend'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->button()
            ->extraAttributes(['class' => 'hd-stacked-btn'])
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPaperAirplane)
            ->modalHeading(fn (InvitationRequest $record): string => __('Invite :name?', ['name' => $record->name()]))
            ->modalDescription(fn (InvitationRequest $record): string => __('The link goes to :email. It is valid for :days days and works once.', ['email' => $record->email, 'days' => Invitation::LIFETIME_DAYS]))
            ->modalContent(fn (InvitationRequest $record) => view('filament.admin.request', ['request' => $record]))
            ->modalSubmitActionLabel(__('Send invitation'))
            ->action(function (InvitationRequest $record, SendRegistrationInvitation $send): void {
                $send($record);
                AdminLog::write('invitation sent', $record);
                Notification::make()->title(__('Invitation sent to :email.', ['email' => $record->email]))->success()->send();
            });
    }

    private static function declineAction(): Action
    {
        return Action::make('decline')
            ->label(__('Decline'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->button()
            ->extraAttributes(['class' => 'hd-stacked-btn'])
            ->visible(fn (InvitationRequest $record): bool => $record->status() !== RequestStatus::Rejected)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedNoSymbol)
            ->modalHeading(fn (InvitationRequest $record): string => __('Decline :name?', ['name' => $record->name()]))
            ->modalDescription(__('The person is not told. A link that was already sent stops working. The request is deleted after :days days; until then you can still send an invitation.', ['days' => Cleanup::REQUEST_DAYS]))
            ->modalContent(fn (InvitationRequest $record) => view('filament.admin.request', ['request' => $record]))
            ->action(function (InvitationRequest $record): void {
                $record->reject();
                AdminLog::write('request declined', $record);
                Notification::make()->title(__('Request declined.'))->success()->send();
            });
    }

    private static function deleteAction(): Action
    {
        return Action::make('deleteRequest')
            ->label(__('Delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->button()
            ->extraAttributes(['class' => 'hd-stacked-btn'])
            ->requiresConfirmation()
            ->modalHeading(fn (InvitationRequest $record): string => __('Delete the request by :name?', ['name' => $record->name()]))
            ->modalDescription(fn (InvitationRequest $record): string => __('The request is gone for good, and a link that was already sent stops working. :email can ask for an invitation again right away. An existing account stays.', ['email' => $record->email]))
            ->action(function (InvitationRequest $record): void {
                $record->forget();
                AdminLog::write('request deleted', $record);
                Notification::make()->title(__('Request deleted.'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListInvitationRequests::route('/')];
    }
}
