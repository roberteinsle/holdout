<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Someone asked the operator for an invitation to a public installation. The admin only
 * sees it after the person confirmed their email address. Once invited, it holds the link's token
 * (only the hash); it is deleted as soon as the account exists. Not related to a household's own invitations.
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'message', 'locale'])]
#[Hidden(['token_hash', 'confirmation_hash'])]
class InvitationRequest extends Model
{
    /** How long the link to confirm the email address works; then the request is deleted. */
    public const CONFIRMATION_DAYS = 7;

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'expires_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function name(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function status(): RequestStatus
    {
        return match (true) {
            $this->confirmed_at === null => RequestStatus::Unconfirmed,
            $this->rejected_at !== null => RequestStatus::Rejected,
            $this->expires_at === null => RequestStatus::Open,
            $this->expires_at->isPast() => RequestStatus::Expired,
            default => RequestStatus::Invited,
        };
    }

    /** @param Builder<self> $query */
    public function scopeConfirmed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at');
    }

    /** @param Builder<self> $query */
    public function scopeUnanswered(Builder $query): void
    {
        $query->confirmed()->whereNull('rejected_at')->whereNull('expires_at');
    }

    /** Returns the plain token for the link that confirms the email address. */
    public function askForConfirmation(): string
    {
        $plain = Str::random(64);
        $this->forceFill(['confirmation_hash' => hash('sha256', $plain)])->save();

        return $plain;
    }

    public static function findUnconfirmed(string $plain): ?self
    {
        return self::query()
            ->where('confirmation_hash', hash('sha256', $plain))
            ->whereNull('confirmed_at')
            ->where('created_at', '>', now()->subDays(self::CONFIRMATION_DAYS))
            ->first();
    }

    /** False if someone else was faster: the emails that follow go out only once. */
    public function confirm(): bool
    {
        return self::query()->whereKey($this->id)->whereNull('confirmed_at')
            ->update(['confirmed_at' => now(), 'confirmation_hash' => null]) === 1;
    }

    /** Returns the plain token for the link. An earlier link stops working. */
    public function invite(): string
    {
        $plain = Str::random(64);

        $this->forceFill([
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
            'rejected_at' => null,
        ])->save();

        return $plain;
    }

    /** A link that was already sent stops working. */
    public function reject(): void
    {
        $this->forceFill(['token_hash' => null, 'expires_at' => null, 'rejected_at' => now()])->save();
    }

    /** Deletes the request and its link, and the address can ask again right away. An existing account stays. */
    public function forget(): void
    {
        $this->delete();

        // The limits per address in the AppServiceProvider; the middleware hashes name and key like this.
        foreach (['email-hour:', 'email-day:'] as $limit) {
            RateLimiter::clear(md5('invitation-request'.$limit.$this->email));
        }
    }

    public static function findValid(string $plain): ?self
    {
        return self::query()
            ->where('token_hash', hash('sha256', $plain))
            ->where('expires_at', '>', now())
            ->first();
    }
}
