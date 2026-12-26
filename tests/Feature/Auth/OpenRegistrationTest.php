<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Mail\MagicLinkMail;
use App\Models\Household;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OpenRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['holdout.open_registration' => true]);
        Mail::fake();
    }

    /** @param array<string, mixed> $override */
    private function register(array $override = [])
    {
        return $this->post('/register', $override + [
            'household' => 'The Millers',
            'name' => 'Sam Miller',
            'email' => 'sam@example.com',
            'adults' => 2,
            'children' => 1,
        ]);
    }

    public function test_the_sign_in_page_links_to_registration_even_on_a_fresh_installation(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('register'));
        $this->get('/register')->assertOk()->assertSee('only your household sees your supply');
    }

    public function test_everyone_gets_their_own_household(): void
    {
        $first = User::factory()->owner()->create();

        $this->register()->assertRedirect(route('login.sent'));

        $second = User::query()->where('email', 'sam@example.com')->sole();
        $this->assertSame(Role::Owner, $second->role);
        $this->assertNotSame($first->household_id, $second->household_id);
        $this->assertNull($second->email_verified_at);
        $this->assertGuest();
        Mail::assertQueued(MagicLinkMail::class, fn ($mail) => $mail->user->is($second));
    }

    public function test_a_known_address_gets_a_sign_in_link_and_the_same_answer(): void
    {
        $user = User::factory()->owner()->create(['email' => 'sam@example.com', 'name' => 'Sam']);

        $this->register(['email' => 'SAM@example.com', 'name' => 'Eve'])
            ->assertRedirect(route('login.sent'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Sam', $user->fresh()->name);
        $this->assertSame(1, Household::query()->count());
        Mail::assertQueued(MagicLinkMail::class, fn ($mail) => $mail->user->is($user));
    }

    public function test_bots_that_fill_the_hidden_field_create_nothing(): void
    {
        $this->register(['website' => 'https://spam.example'])->assertRedirect(route('login.sent'));

        $this->assertDatabaseCount('users', 0);
        Mail::assertNothingQueued();
    }

    public function test_names_cannot_contain_links(): void
    {
        $this->register(['household' => 'Visit evil.com', 'name' => 'http://evil.example'])
            ->assertSessionHasErrors(['household', 'name']);

        $this->register(['household' => 'Familie Dr. Müller-Groß', 'name' => "Dr.Anna O'Neil jr."])
            ->assertSessionHasNoErrors();
    }

    public function test_one_ip_address_can_only_register_a_few_households_per_day(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->register(['email' => "person{$i}@example.com"])->assertRedirect();
            $this->travel(1)->minutes();
        }

        $this->register(['email' => 'one-more@example.com'])->assertTooManyRequests();
        $this->assertDatabaseCount('households', 20);
    }
}
