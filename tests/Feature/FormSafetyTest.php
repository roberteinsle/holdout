<?php

namespace Tests\Feature;

use App\Enums\MemberType;
use App\Filament\Pages\HouseholdSettings;
use App\Filament\Pages\Profile;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Household;
use App\Models\User;
use App\Modules\Inventory\Filament\Pages\Scan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Nothing typed is lost by accident, nothing is sent twice, and every field says what it is for. */
class FormSafetyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $household = Household::factory()->create();
        $household->setMemberCount(MemberType::Adult, 2);
        $this->owner = User::factory()->owner()->for($household)->create();
    }

    public function test_guest_forms_say_that_they_are_being_sent(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-busy="Sending …"', false);
        $this->get('/login/code')->assertOk()->assertSee('data-busy="One moment …"', false);
    }

    public function test_pages_with_a_form_warn_before_unsaved_entries_are_lost(): void
    {
        $this->actingAs($this->owner);

        foreach (['/products/create', '/profile', '/household', '/photo-assistant'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="hd-unsaved-changes"', false)
                ->assertSee('setUpFilamentUnsavedDataChangesAlert', false);
        }
    }

    public function test_saved_entries_no_longer_count_as_unsaved(): void
    {
        $this->actingAs($this->owner);

        foreach ([HouseholdSettings::class, Profile::class] as $page) {
            $component = Livewire::test($page);
            $before = $component->get('savedDataHash');

            $component->fillForm(['name' => 'Changed'])->assertSet('savedDataHash', $before)
                ->call('save')->assertHasNoFormErrors();

            $this->assertNotSame($before, $component->get('savedDataHash'), $page);
        }
    }

    public function test_removing_a_person_says_that_their_account_is_deleted(): void
    {
        $member = User::factory()->for($this->owner->household)->create(['name' => 'Kim', 'email' => 'kim@example.com']);

        Livewire::actingAs($this->owner)->test(ListUsers::class)
            ->mountTableAction('delete', $member)
            ->assertMountedActionModalSee('Remove Kim?')
            ->assertMountedActionModalSee('The account of Kim (kim@example.com) and its sign-in methods are deleted right away.')
            ->assertMountedActionModalSee('Remove and delete account')
            ->callMountedTableAction();

        $this->assertModelMissing($member);
    }

    public function test_every_single_field_has_a_visible_label(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(Scan::class)->assertSeeHtml('for="scan-code"')->assertSeeHtml('id="scan-code"');
        Livewire::test(Profile::class)
            ->assertSeeHtml('for="passkey-name"')->assertSeeHtml('id="passkey-name"')
            ->set('totpQrCode', 'data:,')->assertSeeHtml('for="totp-code"')->assertSeeHtml('id="totp-code"');
    }

    public function test_waiting_is_written_out(): void
    {
        $this->get('/login')->assertSee('data-passkey-login data-busy="One moment …"', false);

        $this->actingAs($this->owner);

        $this->get('/')->assertOk()->assertSee('id="hd-page-loading"', false);
        $this->get('/scan')->assertOk()->assertSee('Camera is starting …');
        $this->get('/products/create')->assertOk()->assertSee('wire:target="data.barcode"', false)->assertSee('Looking up …');
        $this->get('/print')->assertOk()->assertSee('Updating …')->assertSee('The copy could not be updated.');
        // The export is a download: the page stays, so no "Loading …".
        $this->get('/profile')->assertOk()->assertSee('data-download', false);
    }

    public function test_the_days_of_supply_come_with_the_page(): void
    {
        $this->actingAs($this->owner)->get('/')->assertOk()->assertSee('of '.$this->owner->household->target_days.' days');
    }
}
