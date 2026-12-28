<?php

namespace Tests\Feature;

use App\Actions\InviteMember;
use App\Enums\Role;
use App\Filament\Resources\Invitations\Pages\ListInvitations;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function inviteAs(User $owner, string $email): string
    {
        Mail::fake();

        $this->actingAs($owner);
        Livewire::test(ListUsers::class)
            ->callAction('invite', ['email' => $email, 'name' => 'Alex'])
            ->assertHasNoActionErrors();

        $url = null;
        Mail::assertQueued(InvitationMail::class, function (InvitationMail $mail) use (&$url) {
            $url = $mail->url;

            return true;
        });

        auth()->logout();

        return basename(parse_url($url, PHP_URL_PATH));
    }

    public function test_an_owner_invites_and_the_invitee_joins_as_member(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $this->inviteAs($owner, 'alex@example.com');

        $this->get(route('invitations.show', $token))->assertOk()->assertSee($owner->household->name);

        $this->post(route('invitations.accept', $token), ['name' => 'Alex Miller'])
            ->assertRedirect(route('filament.app.pages.profile', ['welcome' => 1]));

        $member = User::query()->where('email', 'alex@example.com')->sole();
        $this->assertAuthenticatedAs($member);
        $this->assertSame($owner->household_id, $member->household_id);
        $this->assertSame(Role::Member, $member->role);
        $this->assertDatabaseCount('invitations', 0);
    }

    public function test_the_invitation_page_states_terms_minimum_age_and_privacy_policy(): void
    {
        $token = $this->inviteAs(User::factory()->owner()->create(), 'alex@example.com');

        // A private installation has no legal pages to link to.
        $this->get(route('invitations.show', $token))->assertOk()->assertDontSee('/terms')->assertDontSee('/privacy');

        $this->openRegistration();

        $this->get(route('invitations.show', $token))->assertOk()
            ->assertSeeInOrder([route('legal.terms'), 'at least 16 years old', route('legal.privacy'), 'Accept invitation'], false);
    }

    public function test_an_invitation_works_only_once_and_expires(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $this->inviteAs($owner, 'alex@example.com');

        $this->travel(Invitation::LIFETIME_DAYS + 1)->days();

        $this->post(route('invitations.accept', $token), ['name' => 'Alex'])->assertRedirect(route('invitations.show', $token));
        $this->assertGuest();
        $this->get(route('invitations.show', $token))->assertSee('This invitation no longer works');
    }

    public function test_members_cannot_invite_or_see_invitations(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member);
        Livewire::test(ListUsers::class)->assertActionHidden('invite');
        $this->get(ListInvitations::getUrl())->assertForbidden();
    }

    public function test_people_of_the_own_household_cannot_be_invited(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();

        $this->actingAs($owner);
        Livewire::test(ListUsers::class)
            ->callAction('invite', ['email' => $member->email])
            ->assertHasActionErrors(['email']);
    }

    public function test_inviting_does_not_reveal_accounts_in_other_households(): void
    {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->owner()->create();

        $token = $this->inviteAs($owner, $other->email);

        // Only the person who receives the email learns why it does not work.
        $this->get(route('invitations.show', $token))->assertOk()->assertSee('You already have an account');
        $this->post(route('invitations.accept', $token), ['name' => 'Eve'])->assertRedirect(route('invitations.show', $token));

        $this->assertGuest();
        $this->assertNotSame($owner->household_id, $other->fresh()->household_id);
    }

    public function test_an_invitation_replaces_an_unconfirmed_account_with_the_same_address(): void
    {
        $owner = User::factory()->owner()->create();
        $squatter = User::factory()->owner()->unverified()->create(['email' => 'alex@example.com']);
        $household = $squatter->household;
        $token = $this->inviteAs($owner, 'alex@example.com');

        $this->post(route('invitations.accept', $token), ['name' => 'Alex'])->assertRedirect();

        $this->assertModelMissing($squatter);
        $this->assertModelMissing($household);
        $this->assertSame($owner->household_id, User::query()->where('email', 'alex@example.com')->sole()->household_id);
    }

    public function test_a_household_can_only_send_a_limited_number_of_invitations(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->owner()->create());

        for ($i = 0; $i <= InviteMember::PER_DAY; $i++) {
            Livewire::test(ListUsers::class)->callAction('invite', ['email' => "person{$i}@example.com"]);
        }

        Mail::assertQueued(InvitationMail::class, InviteMember::PER_DAY);
        $this->assertDatabaseCount('invitations', InviteMember::PER_DAY);
    }

    public function test_names_in_invitations_cannot_contain_links(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        foreach (['Win at evil.com', 'https://evil.example', '[click](x)', 'a@b.de'] as $name) {
            Livewire::test(ListUsers::class)
                ->callAction('invite', ['email' => 'alex@example.com', 'name' => $name])
                ->assertHasActionErrors(['name']);
        }
    }

    public function test_owners_can_remove_members_but_not_themselves(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();
        $stranger = User::factory()->create();

        $this->actingAs($owner);
        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$owner, $member])
            ->assertCanNotSeeTableRecords([$stranger])
            ->assertActionHidden(TestAction::make('delete')->table($owner))
            ->callAction(TestAction::make('delete')->table($member));

        $this->assertModelMissing($member);
    }
}
