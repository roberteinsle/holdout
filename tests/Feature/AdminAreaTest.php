<?php

namespace Tests\Feature;

use App\Enums\RegistrationMode;
use App\Filament\Admin\Pages\Overview;
use App\Filament\Admin\Resources\Accounts\Pages\ListAccounts;
use App\Filament\Admin\Resources\Households\Pages\ListHouseholds;
use App\Models\Household;
use App\Models\LoginToken;
use App\Models\User;
use App\Modules\Inventory\Models\Product;
use App\Support\PasskeyProof;
use App\Support\Registration;
use Database\Seeders\CategorySeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyConfirmationResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAreaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        config(['holdout.admin_emails' => ['admin@example.com']]);
        $this->admin = User::factory()->owner()->create(['email' => 'admin@example.com']);
    }

    private function openPanel(): void
    {
        $this->actingAs($this->admin);
        $this->withPasskey();
        Filament::setCurrentPanel('admin');
    }

    private function withPasskey(): void
    {
        session(['auth.password_confirmed_at' => time()]);
        PasskeyProof::give($this->admin);
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return ['overview' => ['/verwaltung'], 'households' => ['/verwaltung/households'], 'accounts' => ['/verwaltung/accounts'], 'legal' => ['/verwaltung/legal'], 'requests' => ['/verwaltung/requests']];
    }

    #[DataProvider('pages')]
    public function test_only_the_admin_gets_in(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->owner()->create())->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertRedirect('/verwaltung/passkey');
        $this->withPasskey();
        $this->get($url)->assertOk();
    }

    public function test_a_signed_in_admin_confirms_with_the_passkey_and_the_app_stays_open(): void
    {
        $this->get('/verwaltung/passkey')->assertRedirect('/login');
        $this->actingAs(User::factory()->owner()->create())->get('/verwaltung/passkey')->assertForbidden();

        $this->actingAs($this->admin)->get('/')->assertOk();
        // Without a passkey the page leads to the profile.
        $this->get('/verwaltung/passkey')->assertOk()->assertSee('/profile')->assertDontSee('data-passkey-confirm');
        $this->admin->passkeys()->create(['name' => 'Phone', 'credential_id' => 'abc', 'credential' => []]);
        $this->actingAs($this->admin->fresh())->get('/verwaltung/passkey')->assertOk()->assertSee('data-passkey-confirm');
    }

    public function test_the_passkey_confirmation_expires_and_belongs_to_one_person(): void
    {
        PasskeyProof::give(User::factory()->create());
        $this->actingAs($this->admin)->get('/verwaltung')->assertRedirect('/verwaltung/passkey');

        $this->withPasskey();
        $this->get('/verwaltung')->assertOk();

        session(['passkey_proof' => ['user' => $this->admin->id, 'at' => time() - 20000]]);
        $this->get('/verwaltung')->assertRedirect('/verwaltung/passkey');
        $this->get('/')->assertOk();
    }

    public function test_an_email_link_does_not_open_the_admin_area(): void
    {
        $this->post(route('login.consume', LoginToken::issueFor($this->admin)));

        $this->assertAuthenticatedAs($this->admin);
        $this->get('/verwaltung')->assertRedirect('/verwaltung/passkey');
    }

    public function test_signing_in_or_confirming_with_a_passkey_opens_it(): void
    {
        foreach ([PasskeyLoginResponse::class, PasskeyConfirmationResponse::class] as $contract) {
            session()->forget('passkey_proof');
            $request = Request::create('/');
            $request->setLaravelSession(session()->driver());
            $request->setUserResolver(fn () => $this->admin);
            app($contract)->toResponse($request);

            $this->assertTrue(PasskeyProof::has($this->admin), $contract);
        }
    }

    public function test_the_address_only_counts_once_it_is_confirmed(): void
    {
        $this->admin->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->admin)->get('/verwaltung')->assertForbidden();
    }

    public function test_without_a_configured_address_nobody_is_admin(): void
    {
        config(['holdout.admin_emails' => []]);

        $this->actingAs($this->admin)->get('/verwaltung')->assertForbidden();
    }

    public function test_the_menu_entry_is_only_there_for_the_admin(): void
    {
        $this->actingAs($this->admin)->get('/')->assertSee('/verwaltung');
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('/verwaltung');
    }

    public function test_the_admin_sees_households_and_accounts_but_no_supply(): void
    {
        $other = User::factory()->owner()->create(['name' => 'Other person']);
        Product::factory()->for($other->household)->create(['name' => 'Secret beans']);

        $this->actingAs($this->admin);
        $this->withPasskey();

        $this->get('/verwaltung/households')->assertSee($other->household->name)->assertDontSee('Secret beans');
        $this->get('/verwaltung/accounts')->assertSee('Other person')->assertDontSee('Secret beans');
        $this->assertSame([], array_filter(
            [...Filament::getPanel('admin')->getResources(), ...Filament::getPanel('admin')->getPages(), ...Filament::getPanel('admin')->getWidgets()],
            fn (string $class): bool => ! str_starts_with($class, 'App\\Filament\\Admin\\'),
        ));

        // In the app itself the admin is a normal person: only their own household.
        $this->get('/users')->assertOk()->assertDontSee('Other person');
    }

    public function test_a_blocked_account_is_signed_out_and_cannot_get_back_in(): void
    {
        $user = User::factory()->owner()->create();
        $other = User::factory()->for($user->household)->create();
        $this->openPanel();
        Livewire::test(ListAccounts::class)->callAction(TestAction::make('block')->table($user));
        $user = $user->fresh();
        $this->assertNotNull($user->blocked_at);

        foreach (['/', '/printout', '/export', '/profile'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect('/login')->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->post(route('login.consume', LoginToken::issueFor($user)));
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($other->fresh())->get('/')->assertOk();

        $this->openPanel();
        Livewire::test(ListAccounts::class)->callAction(TestAction::make('unblock')->table($user));
        $this->actingAs($user->fresh())->get('/')->assertOk();
    }

    public function test_blocked_people_read_why_in_their_language(): void
    {
        $user = User::factory()->owner()->create(['locale' => 'de']);
        $user->forceFill(['blocked_at' => now()])->save();

        foreach (['/', '/printout'] as $url) {
            $this->actingAs($user)->get($url)->assertSessionHasErrors(['email' => 'Dieses Konto ist gesperrt.']);
        }
    }

    public function test_livewire_requests_of_blocked_people_are_refused(): void
    {
        $this->admin->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($this->admin)->get('/printout', ['X-Livewire' => '1'])->assertStatus(419);
        $this->assertGuest();
    }

    public function test_blocking_a_household_blocks_everyone_in_it(): void
    {
        $user = User::factory()->owner()->create();
        $member = User::factory()->for($user->household)->create();
        $this->openPanel();
        Livewire::test(ListHouseholds::class)->callAction(TestAction::make('block')->table($user->household));

        foreach ([$user, $member] as $person) {
            $this->actingAs($person->fresh())->get('/')->assertRedirect('/login');
        }
        $this->actingAs($this->admin->fresh())->get('/')->assertOk();
    }

    public function test_the_admin_cannot_block_or_delete_themselves(): void
    {
        $this->openPanel();

        Livewire::test(ListAccounts::class)
            ->assertActionHidden(TestAction::make('block')->table($this->admin))
            ->assertActionHidden(TestAction::make('deleteAccount')->table($this->admin));
        Livewire::test(ListHouseholds::class)
            ->assertActionHidden(TestAction::make('block')->table($this->admin->household))
            ->assertActionHidden(TestAction::make('deleteHousehold')->table($this->admin->household));
    }

    public function test_deleting_a_household_needs_its_name(): void
    {
        $user = User::factory()->owner()->create();
        $product = Product::factory()->for($user->household)->create();
        $household = $user->household;
        $this->openPanel();

        Livewire::test(ListHouseholds::class)
            ->callAction(TestAction::make('deleteHousehold')->table($household), ['confirmation' => 'Wrong'])
            ->assertHasFormErrors(['confirmation']);
        $this->assertModelExists($household);

        Livewire::test(ListHouseholds::class)
            ->callAction(TestAction::make('deleteHousehold')->table($household), ['confirmation' => $household->name]);
        $this->assertDatabaseMissing('households', ['id' => $household->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertModelExists($this->admin);
    }

    public function test_deleting_accounts(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();
        $this->openPanel();

        // The only owner of a household with other people stays.
        Livewire::test(ListAccounts::class)->callAction(TestAction::make('deleteAccount')->table($owner));
        $this->assertModelExists($owner);

        Livewire::test(ListAccounts::class)->callAction(TestAction::make('deleteAccount')->table($member));
        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseHas('households', ['id' => $owner->household_id]);

        // Now alone: the household goes, too.
        Livewire::test(ListAccounts::class)->callAction(TestAction::make('deleteAccount')->table($owner->fresh()));
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('households', ['id' => $owner->household_id]);
    }

    public function test_deleting_needs_a_recent_sign_in(): void
    {
        $user = User::factory()->owner()->create();
        $this->openPanel();
        session(['auth.password_confirmed_at' => time() - 20000]);

        Livewire::test(ListAccounts::class)->callAction(TestAction::make('deleteAccount')->table($user));
        Livewire::test(ListHouseholds::class)
            ->callAction(TestAction::make('deleteHousehold')->table($user->household), ['confirmation' => $user->household->name]);

        $this->assertModelExists($user);
    }

    public function test_the_admin_chooses_who_can_register(): void
    {
        $this->makePublic();
        $this->assertSame(RegistrationMode::Invitation, Registration::mode());

        $this->openPanel();
        Livewire::test(Overview::class)->callAction('registration', ['mode' => RegistrationMode::Closed->value])->assertHasNoActionErrors();
        $this->assertSame(RegistrationMode::Closed, Registration::mode());

        auth()->logout();
        $this->get('/')->assertOk()->assertSee('New accounts are paused')->assertDontSee('href="'.route('register').'"', false)->assertDontSee(route('invitation-request'));
        $this->get('/login')->assertOk()->assertDontSee(route('register'))->assertDontSee(route('invitation-request'));
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', ['household' => 'New', 'name' => 'New', 'email' => 'new@example.com', 'adults' => 1, 'children' => 0]);
        $this->assertSame(1, Household::query()->count());

        $this->openPanel();
        Livewire::test(Overview::class)->callAction('registration', ['mode' => RegistrationMode::Open->value]);
        auth()->logout();
        $this->get('/register')->assertOk();
    }

    public function test_the_choice_cannot_override_the_environment(): void
    {
        $this->openPanel();

        Livewire::test(Overview::class)->assertActionHidden('registration');
        $this->get('/verwaltung')->assertSee('Turned off in the server settings');
    }

    public function test_the_app_navigation_ends_with_the_admin_area(): void
    {
        $this->actingAs($this->admin)->get('/')->assertOk();

        $this->assertSame('Administration', last($this->navigationLabels()));
    }

    public function test_the_way_back_to_the_app_is_below_the_overview(): void
    {
        $this->actingAs($this->admin);
        $this->withPasskey();
        $this->get('/verwaltung')->assertOk();

        $this->assertSame(['Overview', 'Back to the app'], array_slice($this->navigationLabels(), 0, 2));
    }

    /** @return list<string> */
    private function navigationLabels(): array
    {
        return collect(Filament::getNavigation())
            ->flatMap(fn ($group) => $group->getItems())
            ->map(fn ($item) => $item->getLabel())
            ->values()->all();
    }

    public function test_other_people_do_not_see_the_link_to_the_admin_area(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')->assertOk()->assertDontSee('/verwaltung');
    }
}
