<?php

namespace App\Filament\Pages;

use App\Actions\DeleteHousehold;
use App\Rules\PlainName;
use App\Support\Locales;
use App\Support\RecentSignIn;
use App\Support\Totp;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Laravel\Passkeys\Actions\DeletePasskey;
use Laravel\Passkeys\Passkey;
use Livewire\Attributes\Url;

/**
 * The signed-in person's profile: name and language, and their sign-in methods
 * (passkeys and the authenticator-app backup). Reached from the user menu.
 */
class Profile extends Page
{
    use HasUnsavedDataChangesAlert;

    protected string $view = 'filament.pages.profile';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'profile';

    /** @var array<string, mixed> name and language */
    public ?array $data = [];

    #[Url]
    public bool $welcome = false;

    /** Shown during authenticator setup; the secret itself stays in the session. */
    public ?string $totpQrCode = null;

    public ?string $totpSecretForDisplay = null;

    public string $totpCode = '';

    /** @var list<string> Shown once after setup or regeneration. */
    public array $recoveryCodes = [];

    public function getTitle(): string
    {
        return __('Profile');
    }

    public function mount(): void
    {
        $this->form->fill([
            'name' => auth()->user()->name,
            'locale' => auth()->user()->locale ?? app()->getLocale(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(100)
                    ->rule(new PlainName),
                Select::make('locale')
                    ->label(__('Language'))
                    ->options(Locales::SUPPORTED)
                    ->required()
                    ->rule(Rule::in(Locales::codes()))
                    ->selectablePlaceholder(false),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();

        $user->update(['name' => $data['name'], 'locale' => $data['locale']]);

        $this->rememberData();
        Notification::make()->title(__('Saved.'))->success()->send();

        if ($user->wasChanged('locale')) {
            // Reload so the whole app switches to the new language.
            app()->setLocale($data['locale']);
            $this->redirect(static::getUrl());
        }
    }

    /** @return Collection<int, Passkey> */
    public function getPasskeys(): Collection
    {
        return auth()->user()->passkeys()->latest()->get();
    }

    public function deletePasskey(int $id, DeletePasskey $deletePasskey): void
    {
        $user = auth()->user();
        $passkey = $user->passkeys()->findOrFail($id);

        if (! $this->ensureRecentlyConfirmed('deletePasskey', [$id])) {
            return;
        }

        $deletePasskey($user, $passkey);

        Notification::make()->title(__('Passkey removed.'))->success()->send();
    }

    public function startTotpSetup(Totp $totp): void
    {
        if (! $this->ensureRecentlyConfirmed('startTotpSetup')) {
            return;
        }

        $secret = $totp->generateSecret();
        session()->put('totp.pending_secret', $secret);

        $this->totpQrCode = $totp->qrCode(auth()->user(), $secret);
        $this->totpSecretForDisplay = trim(chunk_split($secret, 4, ' '));
        $this->totpCode = '';
    }

    public function confirmTotpSetup(Totp $totp): void
    {
        $this->validate(['totpCode' => ['required', 'string', 'max:10']]);

        $secret = session('totp.pending_secret');

        if (! is_string($secret) || ! $totp->verifySecret($secret, $this->totpCode)) {
            $this->addError('totpCode', __('This code is not correct. Check the time on your phone and try again.'));

            return;
        }

        $this->recoveryCodes = $totp->generateRecoveryCodes();

        auth()->user()->forceFill([
            'totp_secret' => $secret,
            'totp_confirmed_at' => now(),
            'totp_recovery_codes' => $this->recoveryCodes,
            'totp_last_used_step' => null,
        ])->save();

        session()->forget('totp.pending_secret');
        $this->reset('totpQrCode', 'totpSecretForDisplay', 'totpCode');

        Notification::make()->title(__('Authenticator app set up.'))->success()->send();
    }

    public function cancelTotpSetup(): void
    {
        session()->forget('totp.pending_secret');
        $this->reset('totpQrCode', 'totpSecretForDisplay', 'totpCode');
    }

    public function regenerateRecoveryCodes(Totp $totp): void
    {
        $user = auth()->user();

        if (! $user->hasTotpEnabled() || ! $this->ensureRecentlyConfirmed('regenerateRecoveryCodes')) {
            return;
        }

        $this->recoveryCodes = $totp->generateRecoveryCodes();
        $user->forceFill(['totp_recovery_codes' => $this->recoveryCodes])->save();
    }

    public function disableTotp(): void
    {
        if (! $this->ensureRecentlyConfirmed('disableTotp')) {
            return;
        }

        auth()->user()->forceFill([
            'totp_secret' => null,
            'totp_confirmed_at' => null,
            'totp_recovery_codes' => null,
            'totp_last_used_step' => null,
        ])->save();

        $this->recoveryCodes = [];

        Notification::make()->title(__('Authenticator app removed.'))->success()->send();
    }

    public function askToDeleteAccount(): void
    {
        if ($this->ensureRecentlyConfirmed('askToDeleteAccount')) {
            $this->mountAction('deleteAccount');
        }
    }

    public function askToDeleteHousehold(): void
    {
        if ($this->ensureRecentlyConfirmed('askToDeleteHousehold')) {
            $this->mountAction('deleteHousehold');
        }
    }

    /** Delete only this person's account; the household stays with the others. */
    public function deleteAccountAction(): Action
    {
        return Action::make('deleteAccount')
            ->label(__('Delete my account'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => ! auth()->user()->isAloneInHousehold() && ! auth()->user()->isLastOwnerWithOthers())
            ->modalDescription(__('Your account and your sign-in methods are deleted right away. The supply stays with your household; your entries in the history lose your name. This cannot be undone.'))
            ->action(function (): void {
                if (! $this->ensureRecentlyConfirmed('askToDeleteAccount')) {
                    return;
                }

                $user = auth()->user();
                $this->signOut();
                $user->delete();

                $this->redirect(route('goodbye'));
            });
    }

    /** Delete the household with everything in it and every account. Owners only. */
    public function deleteHouseholdAction(): Action
    {
        return Action::make('deleteHousehold')
            ->label(__('Delete household'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => auth()->user()->isOwner())
            ->modalDescription(__('The whole supply, the history, all photos and the accounts of everyone in the household are deleted right away. This cannot be undone.'))
            ->schema([
                TextInput::make('confirmation')
                    ->label(fn (): string => __('Type the household name to confirm: :name', ['name' => auth()->user()->household->name]))
                    ->required()
                    ->autocomplete(false)
                    ->in(fn (): array => [auth()->user()->household->name])
                    ->validationMessages(['in' => __('This is not the name of the household.')]),
            ])
            ->action(function (DeleteHousehold $deleteHousehold): void {
                if (! $this->ensureRecentlyConfirmed('askToDeleteHousehold')) {
                    return;
                }

                $household = auth()->user()->household;
                $this->signOut();
                $deleteHousehold($household);

                $this->redirect(route('goodbye'));
            });
    }

    /** Before deleting: signing out afterwards would save the deleted account again (new remember token). */
    private function signOut(): void
    {
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    /**
     * Changing sign-in methods needs a recent sign-in, the same rule
     * laravel/passkeys applies to adding passkeys. If it is too old, users with a
     * passkey confirm with it in the browser and the action runs again;
     * everyone else is asked to sign in again with an email link.
     *
     * @param  array<int, mixed>  $arguments
     */
    private function ensureRecentlyConfirmed(string $retryMethod, array $arguments = []): bool
    {
        if (RecentSignIn::exists()) {
            return true;
        }

        if (auth()->user()->hasPasskeysEnabled()) {
            $this->dispatch('holdout-confirm-passkey', method: $retryMethod, arguments: $arguments);

            return false;
        }

        Notification::make()
            ->title(__('For your security, please sign in again first.'))
            ->body(__('Sign out and sign in again with an email link, then try once more.'))
            ->warning()
            ->persistent()
            ->send();

        return false;
    }
}
