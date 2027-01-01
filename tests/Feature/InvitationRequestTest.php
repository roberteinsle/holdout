<?php

namespace Tests\Feature;

use App\Enums\MemberType;
use App\Enums\RegistrationMode;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\InvitationRequests\InvitationRequestResource;
use App\Filament\Admin\Resources\InvitationRequests\Pages\ListInvitationRequests;
use App\Mail\ConfirmInvitationRequestMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\InvitationRequestReceivedMail;
use App\Mail\MagicLinkMail;
use App\Mail\RegistrationInvitationMail;
use App\Models\Invitation;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Support\PasskeyProof;
use App\Support\Registration;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

/** By invitation only: ask, decide in the admin area, create the household with the link. */
class InvitationRequestTest extends TestCase
{
    use RefreshDatabase;

    private const HOUSEHOLD = ['household' => 'The Millers', 'name' => 'Sam Miller', 'adults' => 2, 'children' => 1];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->makePublic();
        config(['holdout.admin_emails' => ['admin@example.com']]);
        $this->admin = User::factory()->owner()->create(['email' => 'admin@example.com', 'locale' => 'de']);
        Mail::fake();
    }

    /** @param array<string, mixed> $override */
    private function ask(array $override = []): TestResponse
    {
        return $this->post('/invitation-request', $override + [
            'first_name' => 'Sam',
            'last_name' => 'Miller',
            'email' => 'Sam@Example.com',
            'phone' => '',
            'message' => 'We are neighbours.',
        ]);
    }

    private function confirmationToken(): string
    {
        return basename((string) parse_url(Mail::queued(ConfirmInvitationRequestMail::class)->last()->url, PHP_URL_PATH));
    }

    private function askAndConfirm(): void
    {
        $this->ask();
        $this->post('/invitation-request/confirm/'.$this->confirmationToken())->assertRedirect(route('invitation-request.confirmed'));
    }

    private function decide(string $action, InvitationRequest $request): void
    {
        $this->actingAs($this->admin);
        PasskeyProof::give($this->admin);
        Filament::setCurrentPanel('admin');
        Livewire::test(ListInvitationRequests::class)
            ->callAction(TestAction::make($action)->table($request))
            ->assertHasNoActionErrors();
        auth()->logout();
    }

    private function invitedToken(): string
    {
        $this->askAndConfirm();
        $this->decide('sendInvitation', InvitationRequest::query()->sole());

        return $this->lastToken();
    }

    private function lastToken(): string
    {
        return basename((string) parse_url(Mail::queued(RegistrationInvitationMail::class)->last()->url, PHP_URL_PATH));
    }

    public function test_the_form_names_the_operator_and_links_the_privacy_policy(): void
    {
        $this->get('/invitation-request')->assertOk()
            ->assertSee('How do you know Example Operator?')->assertSee(route('legal.privacy'));
        $this->get('/login')->assertOk()->assertSee(route('invitation-request'));
    }

    public function test_the_admin_hears_about_a_request_only_after_the_address_is_confirmed(): void
    {
        $this->ask(['phone' => '0123 456'])->assertRedirect(route('invitation-request.sent'));
        $this->get(route('invitation-request.sent'))->assertOk()->assertSee('Please confirm your email address');

        $request = InvitationRequest::query()->sole();
        $this->assertSame(['sam@example.com', '0123 456', RequestStatus::Unconfirmed], [$request->email, $request->phone, $request->status()]);
        Mail::assertQueued(ConfirmInvitationRequestMail::class, fn (ConfirmInvitationRequestMail $mail): bool => $mail->hasTo('sam@example.com'));
        Mail::assertQueuedCount(1);
        $this->assertSame(0, InvitationRequestResource::getEloquentQuery()->count());
        $this->assertNull(InvitationRequestResource::getNavigationBadge());

        // Opening the link (mail scanners do that, too) confirms nothing yet.
        $url = '/invitation-request/confirm/'.$this->confirmationToken();
        $this->get($url)->assertOk()->assertSee('Sam Miller');
        Mail::assertQueuedCount(1);

        $this->post($url)->assertRedirect(route('invitation-request.confirmed'));
        $this->get(route('invitation-request.confirmed'))->assertOk()->assertSee('as soon as Example Operator has approved it');
        $this->assertSame(RequestStatus::Open, $request->fresh()->status());
        $this->assertSame('1', InvitationRequestResource::getNavigationBadge());
        $this->assertDatabaseCount('users', 1);
        Mail::assertQueued(InvitationRequestedMail::class, fn (InvitationRequestedMail $mail): bool => $mail->hasTo('admin@example.com')
            && $mail->locale === 'de' && str_ends_with($mail->url, '/verwaltung/requests'));
        Mail::assertQueued(InvitationRequestReceivedMail::class, fn (InvitationRequestReceivedMail $mail): bool => $mail->hasTo('sam@example.com')
            && $mail->operator === 'Example Operator');
        Mail::assertQueuedCount(3);

        // A second click sends nothing again.
        $this->post($url)->assertRedirect($url);
        $this->get($url)->assertSee('This link no longer works');
        Mail::assertQueuedCount(3);

        // The admin's email carries only the name.
        $html = Mail::queued(InvitationRequestedMail::class)->first()->render();
        $this->assertStringContainsString('Sam Miller', $html);
        $this->assertStringNotContainsString('sam@example.com', $html);
    }

    public function test_the_confirmation_link_expires(): void
    {
        $this->ask();
        $this->travel(InvitationRequest::CONFIRMATION_DAYS)->days();
        $this->travel(1)->minutes();

        $this->post('/invitation-request/confirm/'.$this->confirmationToken());

        $this->assertNull(InvitationRequest::query()->sole()->confirmed_at);
        Mail::assertNotQueued(InvitationRequestedMail::class);
    }

    public function test_asking_again_before_confirming_sends_a_new_link(): void
    {
        $this->ask();
        $old = $this->confirmationToken();
        $this->ask(['message' => 'Corrected']);

        $this->assertSame('Corrected', InvitationRequest::query()->sole()->message);
        $this->get("/invitation-request/confirm/{$old}")->assertSee('This link no longer works');
        $this->get('/invitation-request/confirm/'.$this->confirmationToken())->assertSee('Sam Miller');
    }

    public function test_requests_from_before_the_confirmation_step_stay_visible(): void
    {
        $migration = require database_path('migrations/2027_01_01_110000_confirm_invitation_requests.php');
        $migration->down();
        \DB::table('invitation_requests')->insert([
            'first_name' => 'Old', 'last_name' => 'Request', 'email' => 'old@example.com', 'message' => 'Hi', 'locale' => 'de', 'created_at' => now()->subDay(),
        ]);
        $migration->up();

        $this->assertSame(RequestStatus::Open, InvitationRequest::query()->sole()->status());
        $this->assertSame('1', InvitationRequestResource::getNavigationBadge());
    }

    public function test_without_an_invitation_no_way_leads_to_an_account(): void
    {
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', [...self::HOUSEHOLD, 'email' => 'sam@example.com'])->assertRedirect('/login');
        $this->post('/login', ['email' => 'sam@example.com'])->assertRedirect(route('login.sent'));
        $this->get('/register/'.str_repeat('a', 64))->assertOk()->assertSee('This invitation no longer works');
        $this->post('/register/'.str_repeat('a', 64), self::HOUSEHOLD)->assertRedirect();
        // Passkeys can only be added to an existing account.
        $this->getJson('/user/passkeys/options')->assertUnauthorized();
        $this->postJson('/user/passkeys', [])->assertUnauthorized();

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        Mail::assertNothingQueued();
    }

    public function test_an_invited_person_creates_their_household_once(): void
    {
        $token = $this->invitedToken();
        Mail::assertQueued(RegistrationInvitationMail::class, fn (RegistrationInvitationMail $mail): bool => $mail->hasTo('sam@example.com') && $mail->locale === 'en');

        $this->get("/register/{$token}")->assertOk()->assertSee('Sam Miller')->assertSee('sam@example.com')->assertSee('at least 16 years old');
        // The address always comes from the invitation.
        $this->post("/register/{$token}", [...self::HOUSEHOLD, 'email' => 'eve@example.com'])
            ->assertRedirect(route('filament.app.pages.profile', ['welcome' => 1]));

        $user = User::query()->where('email', 'sam@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::Owner, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, $user->household->memberCount(MemberType::Child));
        $this->assertDatabaseCount('invitation_requests', 0);

        auth()->logout();
        $this->post("/register/{$token}", self::HOUSEHOLD)->assertRedirect("/register/{$token}");
        $this->assertGuest();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_the_link_expires_and_can_be_sent_again(): void
    {
        $old = $this->invitedToken();
        $this->travel(Invitation::LIFETIME_DAYS)->days();
        $this->travel(1)->minutes();

        $this->post("/register/{$old}", self::HOUSEHOLD)->assertRedirect("/register/{$old}");
        $this->assertDatabaseCount('users', 1);

        $this->decide('sendInvitation', InvitationRequest::query()->sole());
        $this->get("/register/{$old}")->assertSee('This invitation no longer works');
        $this->get('/register/'.$this->lastToken())->assertSee('Create household');
    }

    public function test_declining_stops_a_link_and_tells_nobody(): void
    {
        $token = $this->invitedToken();
        $request = InvitationRequest::query()->sole();
        $this->decide('decline', $request);

        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status());
        $this->get("/register/{$token}")->assertSee('This invitation no longer works');

        // Asking again gets the same answer, and the admin is not bothered.
        $this->ask()->assertRedirect(route('invitation-request.sent'));
        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status());
        Mail::assertQueued(InvitationRequestedMail::class, 1);
        Mail::assertQueued(RegistrationInvitationMail::class, 1);
    }

    public function test_after_deleting_a_request_the_address_can_ask_again_right_away(): void
    {
        $token = $this->invitedToken();
        $account = User::factory()->owner()->create();
        // Use up the limit per address.
        for ($i = 0; $i < 4; $i++) {
            $this->ask()->assertRedirect();
        }
        $this->travel(2)->minutes();
        $this->ask()->assertTooManyRequests();

        $this->decide('deleteRequest', InvitationRequest::query()->sole());

        $this->assertDatabaseCount('invitation_requests', 0);
        $this->assertModelExists($account);
        $this->get("/register/{$token}")->assertSee('This invitation no longer works');
        $this->askAndConfirm();
        $this->assertSame(RequestStatus::Open, InvitationRequest::query()->sole()->status());

        // Declined ones, too.
        $this->decide('decline', InvitationRequest::query()->sole());
        $this->decide('deleteRequest', InvitationRequest::query()->sole());
        $this->askAndConfirm();
        $this->assertSame(RequestStatus::Open, InvitationRequest::query()->sole()->status());
    }

    public function test_asking_twice_keeps_the_first_request(): void
    {
        $this->askAndConfirm();
        $this->ask(['message' => 'Something else'])->assertRedirect(route('invitation-request.sent'));

        $this->assertSame('We are neighbours.', InvitationRequest::query()->sole()->message);
        Mail::assertQueued(InvitationRequestedMail::class, 1);
    }

    public function test_someone_with_an_account_gets_a_sign_in_link_and_the_same_answer(): void
    {
        $user = User::factory()->owner()->create(['email' => 'sam@example.com']);

        $this->ask()->assertRedirect(route('invitation-request.sent'));

        $this->assertDatabaseCount('invitation_requests', 0);
        Mail::assertQueued(MagicLinkMail::class, fn (MagicLinkMail $mail): bool => $mail->user->is($user));
        Mail::assertNotQueued(InvitationRequestedMail::class);
    }

    public function test_an_invited_person_who_already_joined_a_household_is_told(): void
    {
        $token = $this->invitedToken();
        User::factory()->create(['email' => 'sam@example.com']);

        $this->get("/register/{$token}")->assertOk()->assertSee('You already have an account');
        $this->post("/register/{$token}", self::HOUSEHOLD)->assertRedirect("/register/{$token}");
        $this->assertDatabaseCount('users', 2);
    }

    public function test_invited_people_still_invite_their_own_family(): void
    {
        $this->post('/register/'.$this->invitedToken(), self::HOUSEHOLD);

        $this->assertTrue(auth()->user()->can('create', Invitation::class));
    }

    public function test_input_is_checked_and_bots_are_ignored(): void
    {
        $this->ask(['first_name' => 'Visit evil.com', 'last_name' => '', 'email' => 'nope', 'phone' => str_repeat('1', 51), 'message' => str_repeat('x', 1001)])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'phone', 'message']);
        $this->ask(['website' => 'https://spam.example'])->assertRedirect(route('invitation-request.sent'));

        $this->assertDatabaseCount('invitation_requests', 0);
        Mail::assertNothingQueued();
    }

    public function test_one_ip_address_can_only_send_a_few_requests_per_day(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->ask(['email' => "person{$i}@example.com"])->assertRedirect();
            $this->travel(1)->minutes();
        }

        $this->ask(['email' => 'one-more@example.com'])->assertTooManyRequests();
    }

    public function test_requests_need_invitation_mode_and_an_admin(): void
    {
        foreach ([RegistrationMode::Open, RegistrationMode::Closed] as $mode) {
            Registration::setMode($mode);
            $this->get('/invitation-request')->assertRedirect('/login');
            $this->ask()->assertRedirect('/login');
        }

        Registration::setMode(RegistrationMode::Invitation);
        config(['holdout.admin_emails' => []]);
        $this->get('/invitation-request')->assertRedirect('/login');

        $this->assertDatabaseCount('invitation_requests', 0);
    }

    public function test_the_admin_sees_the_message_as_plain_text(): void
    {
        $this->ask(['message' => '<script>alert(1)</script>']);
        $this->post('/invitation-request/confirm/'.$this->confirmationToken());
        $this->actingAs($this->admin);
        PasskeyProof::give($this->admin);

        $this->get('/verwaltung/requests')->assertOk()->assertSee('Sam Miller')->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_a_paused_registration_becomes_closed(): void
    {
        $migration = require database_path('migrations/2027_01_01_100000_create_invitation_requests_table.php');
        $migration->down();
        \DB::table('settings')->insert(['key' => 'registration_paused', 'value' => '1']);
        $migration->up();

        $this->assertSame(RegistrationMode::Closed, Registration::mode());
    }
}
