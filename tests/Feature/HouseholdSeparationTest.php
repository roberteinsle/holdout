<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use App\Modules\Equipment\Models\EquipmentItem;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Location;
use App\Modules\Inventory\Models\Movement;
use App\Modules\Inventory\Models\Product;
use Database\Seeders\CategorySeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Several households share one installation. Nobody may see or change anything
 * that belongs to another household.
 */
class HouseholdSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    /** One record of every kind, all in the household of the given person. @return array<class-string<Model>, Model> */
    private function recordsOf(User $user, string $marker): array
    {
        $household = $user->household;
        $product = Product::factory()->for($household)->create(['name' => "{$marker} product"]);
        $location = Location::factory()->for($household)->create(['name' => "{$marker} location"]);

        return [
            User::class => $user,
            Invitation::class => $household->invitations()->create([
                'email' => "{$marker}@example.com",
                'role' => 'member',
                'token_hash' => hash('sha256', $marker),
                'expires_at' => now()->addDay(),
            ]),
            Product::class => $product,
            Location::class => $location,
            Batch::class => Batch::factory()->for($product)->create(['location_id' => $location->id, 'best_before' => now()->addDays(5)]),
            Movement::class => Movement::factory()->for($product)->create(),
            EquipmentItem::class => EquipmentItem::factory()->for($household)->create(['name' => "{$marker} equipment"]),
        ];
    }

    public function test_every_resource_only_finds_records_of_the_own_household(): void
    {
        $own = $this->recordsOf(User::factory()->owner()->create(['name' => 'Own person']), 'own');
        $foreign = $this->recordsOf(User::factory()->owner()->create(['name' => 'Foreign person']), 'foreign');

        $this->actingAs($own[User::class]);

        $resources = Filament::getPanel('app')->getResources();
        $this->assertNotEmpty($resources);

        foreach ($resources as $resource) {
            $model = $resource::getModel();
            $this->assertArrayHasKey($model, $foreign, "Add {$model} to recordsOf(), so its separation is tested.");

            $this->assertNotNull($resource::getEloquentQuery()->find($own[$model]->getKey()), "{$resource} hides the own record.");
            $this->assertNull($resource::getEloquentQuery()->find($foreign[$model]->getKey()), "{$resource} finds a foreign record.");

            foreach (['view', 'update', 'delete'] as $ability) {
                $this->assertFalse($own[User::class]->can($ability, $foreign[$model]), "{$ability} is allowed on a foreign {$model}.");
            }

            foreach (['edit', 'view'] as $page) {
                if ($resource::hasPage($page)) {
                    $this->get($resource::getUrl($page, ['record' => $foreign[$model]]))->assertNotFound();
                }
            }

            $this->get($resource::getUrl('index'))->assertOk()->assertDontSee('foreign ')->assertDontSee('Foreign person');
        }
    }

    public function test_pages_and_the_printout_only_show_the_own_household(): void
    {
        $own = User::factory()->owner()->create();
        $this->recordsOf($own, 'own');
        $this->recordsOf(User::factory()->owner()->create(['name' => 'Foreign person']), 'foreign');

        $this->actingAs($own);

        $this->get('/printout')->assertOk()->assertSee('own product')->assertDontSee('foreign ');

        foreach (Filament::getPanel('app')->getPages() as $page) {
            $this->get($page::getUrl())->assertOk()->assertDontSee('foreign ')->assertDontSee('Foreign person');
        }
    }
}
