<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Profile;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Household;
use App\Models\User;
use App\Modules\Equipment\Models\EquipmentItem;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Movement;
use App\Modules\Inventory\Models\Product;
use Database\Seeders\CategorySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        Storage::fake(Product::IMAGE_DISK);
    }

    private function signIn(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        session(['auth.password_confirmed_at' => time()]);
    }

    private function sessionFor(User $user): void
    {
        DB::table('sessions')->insert(['id' => 's'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    }

    public function test_a_member_deletes_only_their_account(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();
        $product = Product::factory()->for($owner->household)->create();
        $movement = Movement::factory()->for($product)->create(['user_id' => $member->id]);
        $this->sessionFor($member);

        $this->signIn($member);
        Livewire::test(Profile::class)
            ->call('askToDeleteAccount')
            ->assertActionMounted('deleteAccount')
            ->callMountedAction()
            ->assertRedirect(route('goodbye'));

        $this->assertGuest();
        $this->assertModelMissing($member);
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertModelExists($owner);
        $this->assertModelExists($product);
        $this->assertNull($movement->fresh()->user_id);
    }

    public function test_deleting_needs_a_recent_sign_in(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();

        $this->actingAs($member);
        Livewire::test(Profile::class)->call('askToDeleteAccount')->assertActionNotMounted('deleteAccount')->assertNotified();
        // Also when the dialog is opened without the button.
        Livewire::test(Profile::class)->callAction('deleteAccount');
        $this->assertModelExists($member);

        $this->actingAs($owner);
        Livewire::test(Profile::class)->callAction('deleteHousehold', ['confirmation' => $owner->household->name]);
        $this->assertModelExists($owner->household);
    }

    public function test_the_only_owner_cannot_leave_others_behind_until_someone_else_is_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();

        $this->signIn($owner);
        Livewire::test(Profile::class)->assertActionHidden('deleteAccount')->assertSee('You are the only owner');

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('makeOwner')->table($owner))
            ->callAction(TestAction::make('makeOwner')->table($member));

        $this->assertSame(Role::Owner, $member->fresh()->role);
        Livewire::test(Profile::class)->callAction('deleteAccount');
        $this->assertModelMissing($owner);
        $this->assertModelExists($member->household);
    }

    public function test_members_cannot_make_owners_or_delete_the_household(): void
    {
        $owner = User::factory()->owner()->create();
        [$member, $other] = User::factory(2)->for($owner->household)->create();

        $this->signIn($member);
        Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('makeOwner')->table($other));
        Livewire::test(Profile::class)->assertActionHidden('deleteHousehold');
        $this->assertFalse($owner->can('promote', User::factory()->create()));
    }

    public function test_an_owner_deletes_the_household_with_everything_in_it_and_nothing_else(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->for($owner->household)->create();
        $records = [];

        foreach ([$owner->household, Household::factory()->create()] as $key => $household) {
            Storage::disk(Product::IMAGE_DISK)->put("product-images/{$key}.jpg", 'x');
            $product = Product::factory()->for($household)->create(['image_path' => "product-images/{$key}.jpg"]);
            $records[$key] = [$product, Batch::factory()->for($product)->create(), EquipmentItem::factory()->for($household)->create()];
        }

        $this->sessionFor($member);
        $this->signIn($owner);

        Livewire::test(Profile::class)
            ->callAction('deleteHousehold', ['confirmation' => 'wrong'])
            ->assertHasActionErrors(['confirmation']);
        $this->assertModelExists($owner->household);

        Livewire::test(Profile::class)
            ->callAction('deleteHousehold', ['confirmation' => $owner->household->name])
            ->assertRedirect(route('goodbye'));

        $this->assertGuest();
        foreach ([$owner->household, $owner, $member, ...$records[0]] as $record) {
            $this->assertModelMissing($record);
        }
        foreach ($records[1] as $record) {
            $this->assertModelExists($record);
        }
        $this->assertDatabaseCount('sessions', 0);
        Storage::disk(Product::IMAGE_DISK)->assertMissing('product-images/0.jpg');
        Storage::disk(Product::IMAGE_DISK)->assertExists('product-images/1.jpg');
    }

    public function test_the_goodbye_page_clears_the_offline_copy(): void
    {
        $this->get('/goodbye')->assertOk()->assertHeader('Clear-Site-Data', '"cache", "storage"');
    }
}
