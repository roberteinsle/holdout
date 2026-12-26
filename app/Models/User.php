<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * A person with an account in the household. There are no passwords: people
 * sign in with a passkey, an email link or an authenticator-app code.
 */
#[Fillable(['name', 'email', 'locale'])]
#[Hidden(['remember_token', 'totp_secret', 'totp_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /** Whoever is deleted is signed out everywhere, and their IP address and browser are forgotten. */
    protected static function booted(): void
    {
        static::deleted(function (User $user): void {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'role' => Role::class,
            'totp_secret' => 'encrypted',
            'totp_confirmed_at' => 'datetime',
            'totp_recovery_codes' => 'encrypted:array',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return HasMany<LoginToken, $this> */
    public function loginTokens(): HasMany
    {
        return $this->hasMany(LoginToken::class);
    }

    public function hasTotpEnabled(): bool
    {
        return $this->totp_confirmed_at !== null;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    /**
     * Whoever runs the installation, named by address in the environment (HOLDOUT_ADMIN_EMAIL). Only counts
     * once the address is confirmed, so nobody gets in by registering with it. Not related to the household role.
     */
    public function isAdmin(): bool
    {
        return $this->email_verified_at !== null
            && in_array(mb_strtolower($this->email), config('holdout.admin_emails'), true);
    }

    /** Blocked in the admin area, alone or with the whole household. */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null || $this->household?->blocked_at !== null;
    }

    /** The last owner cannot leave other people behind: nobody could manage the household any more. */
    public function isLastOwnerWithOthers(): bool
    {
        $others = $this->household->users()->whereKeyNot($this->id);

        return $this->isOwner()
            && (clone $others)->exists()
            && ! $others->where('role', Role::Owner)->exists();
    }

    public function isAloneInHousehold(): bool
    {
        return ! $this->household->users()->whereKeyNot($this->id)->exists();
    }

    /** There is no password; the remember-me cookie must not depend on one. */
    public function getAuthPassword(): string
    {
        return '';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' ? $this->isAdmin() : $this->household_id !== null;
    }
}
