<?php

namespace App\Console\Commands;

use App\Actions\DiscardUnconfirmedAccount;
use App\Models\Invitation;
use App\Models\InvitationRequest;
use App\Models\LoginToken;
use App\Models\User;
use App\Support\Registration;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

/** Runs daily (routes/console.php) and removes personal data nobody needs any more. */
class Cleanup extends Command
{
    public const UNCONFIRMED_DAYS = 7;

    public const INVITATION_DAYS = 30;

    /** After a request was declined or its invitation expired. */
    public const REQUEST_DAYS = 30;

    protected $signature = 'holdout:cleanup';

    protected $description = 'Delete unconfirmed accounts, expired sign-in links, old invitations and requests, and abandoned uploads';

    public function handle(DiscardUnconfirmedAccount $discard): int
    {
        $accounts = 0;

        // With one household per installation this would let a stranger register first, so only on a public installation.
        if (Registration::isPublic()) {
            User::query()
                ->whereNull('email_verified_at')
                ->where('created_at', '<', now()->subDays(self::UNCONFIRMED_DAYS))
                ->eachById(function (User $user) use ($discard, &$accounts): void {
                    $accounts += (int) $discard($user);
                });
        }

        $links = LoginToken::query()->where('expires_at', '<=', now())->delete();
        $invitations = Invitation::query()->where('expires_at', '<', now()->subDays(self::INVITATION_DAYS))->delete();

        // Address never confirmed, declined, or invited but never used.
        $unconfirmedSince = now()->subDays(InvitationRequest::CONFIRMATION_DAYS);
        $requests = InvitationRequest::query()
            ->where(fn (Builder $query) => $query->whereNull('confirmed_at')->where('created_at', '<', $unconfirmedSince))
            ->orWhere('rejected_at', '<', now()->subDays(self::REQUEST_DAYS))
            ->orWhere('expires_at', '<', now()->subDays(self::REQUEST_DAYS))
            ->delete();

        $uploads = $this->deleteAbandonedUploads();

        $this->info("Deleted: {$accounts} unconfirmed accounts, {$links} sign-in links, {$invitations} invitations, {$requests} requests for an invitation, {$uploads} abandoned uploads.");

        return self::SUCCESS;
    }

    /** Photos chosen in a form that was never saved. Livewire only removes them when someone uploads again. */
    private function deleteAbandonedUploads(): int
    {
        $storage = FileUploadConfiguration::storage();
        $deleted = 0;

        foreach ($storage->allFiles(FileUploadConfiguration::path()) as $file) {
            if ($storage->exists($file) && $storage->lastModified($file) < now()->subDay()->timestamp) {
                $deleted += (int) $storage->delete($file);
            }
        }

        return $deleted;
    }
}
