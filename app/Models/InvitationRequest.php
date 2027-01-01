<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Someone asked the operator for an invitation to a public installation. Once invited, it holds the link's token
 * (only the hash); it is deleted as soon as the account exists. Not related to a household's own invitations.
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'message', 'locale'])]
#[Hidden(['token_hash'])]
class InvitationRequest extends Model
{
    protected function casts(): array
    {
        return [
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
            $this->rejected_at !== null => RequestStatus::Rejected,
            $this->expires_at === null => RequestStatus::Open,
            $this->expires_at->isPast() => RequestStatus::Expired,
            default => RequestStatus::Invited,
        };
    }

    /** @param Builder<self> $query */
    public function scopeUnanswered(Builder $query): void
    {
        $query->whereNull('rejected_at')->whereNull('expires_at');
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

    public static function findValid(string $plain): ?self
    {
        return self::query()
            ->where('token_hash', hash('sha256', $plain))
            ->where('expires_at', '>', now())
            ->first();
    }
}
