<?php

namespace Tests\Feature;

use App\Models\LoginToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfirmed_accounts_go_after_a_week_with_open_registration(): void
    {
        $this->openRegistration();
        $old = User::factory()->owner()->unverified()->create(['created_at' => now()->subDays(8)]);
        $new = User::factory()->owner()->unverified()->create();
        $confirmed = User::factory()->owner()->create(['created_at' => now()->subDays(8)]);
        $household = $old->household;

        $this->artisan('holdout:cleanup')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelMissing($household);
        $this->assertModelExists($new);
        $this->assertModelExists($confirmed);
    }

    public function test_the_first_household_of_a_private_installation_stays(): void
    {
        $user = User::factory()->owner()->unverified()->create(['created_at' => now()->subYear()]);

        $this->artisan('holdout:cleanup');

        $this->assertModelExists($user);
    }

    public function test_expired_links_and_old_invitations_go(): void
    {
        $user = User::factory()->owner()->create();
        foreach ([['old', -31], ['recent', -1], ['open', 5]] as [$name, $days]) {
            $user->household->invitations()->create(['email' => "{$name}@example.com", 'role' => 'member', 'token_hash' => $name, 'expires_at' => now()->addDays($days)]);
        }
        LoginToken::issueFor($user);
        $user->loginTokens()->create(['token_hash' => 'expired', 'expires_at' => now()->subMinute()]);

        $this->artisan('holdout:cleanup');

        $this->assertSame(['open@example.com', 'recent@example.com'], $user->household->invitations()->orderBy('email')->pluck('email')->all());
        $this->assertDatabaseMissing('login_tokens', ['token_hash' => 'expired']);
        $this->assertDatabaseCount('login_tokens', 1);
    }

    public function test_abandoned_uploads_go_after_a_day(): void
    {
        $storage = FileUploadConfiguration::storage();
        $storage->put(FileUploadConfiguration::path('old.jpg'), 'x');
        $storage->put(FileUploadConfiguration::path('new.jpg'), 'x');
        touch($storage->path(FileUploadConfiguration::path('old.jpg')), now()->subDays(2)->timestamp);

        $this->artisan('holdout:cleanup')->assertSuccessful();

        $storage->assertMissing(FileUploadConfiguration::path('old.jpg'));
        $storage->assertExists(FileUploadConfiguration::path('new.jpg'));
    }
}
