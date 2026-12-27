<?php

namespace Tests\Feature;

use App\Enums\MemberType;
use App\Filament\Widgets\SupplyStatusWidget;
use App\Models\Household;
use App\Models\User;
use App\Modules\Equipment\Enums\EquipmentStatus;
use App\Modules\Equipment\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Modules\Equipment\Models\EquipmentItem;
use App\Modules\Inventory\Filament\Resources\Batches\Pages\CreateBatch;
use App\Modules\Inventory\Filament\Resources\Batches\Pages\ListBatches;
use App\Modules\Inventory\Filament\Resources\Products\Pages\CreateProduct;
use App\Modules\Inventory\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
use App\Modules\Inventory\Filament\Widgets\QuickActionsWidget;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Product;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tab bar, first steps of a new household, and texts that say what happens. */
class MobileUsabilityTest extends TestCase
{
    use RefreshDatabase;

    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->household = Household::factory()->create(['target_days' => 10]);
        $this->household->setMemberCount(MemberType::Adult, 1);
        $this->actingAs(User::factory()->owner()->for($this->household)->create());
    }

    public function test_the_tab_bar_marks_the_current_place(): void
    {
        Product::factory()->for($this->household)->create();

        foreach (['/' => 'Home', '/products' => 'Supply', '/batches/create' => 'Supply', '/scan' => 'Scan', '/shopping-list' => 'Shopping'] as $url => $label) {
            $html = $this->get($url)->assertOk()->getContent();
            $bar = str($html)->after('class="hd-tab-bar"')->before('</nav>');

            $this->assertSame(1, substr_count($bar, 'aria-current="page"'), $url);
            $this->assertStringContainsString($label === 'Home' ? 'Start page' : $label, strip_tags('<a '.str($bar)->after('aria-current="page"')->before('</a>')), $url);
        }
    }

    public function test_the_page_leaves_room_for_the_rounded_corners_of_a_phone(): void
    {
        preg_match_all('/<meta name="viewport" content="([^"]+)"/', $this->get('/')->assertOk()->getContent(), $tags);

        $this->assertStringContainsString('viewport-fit=cover', last($tags[1]));
    }

    public function test_the_tab_bar_is_only_for_signed_in_people(): void
    {
        auth()->logout();

        $this->get('/login')->assertOk()->assertDontSee('hd-tab-bar');
    }

    public function test_a_new_household_starts_with_its_first_product(): void
    {
        Livewire::test(QuickActionsWidget::class)
            ->assertSee('Scan the first product')
            ->assertSee('/products/create?stock=1')
            ->assertDontSee('/batches/create');
        Livewire::test(SupplyStatusWidget::class)->assertSee('Nothing recorded yet.')->assertDontSee('Missing');

        Livewire::test(CreateBatch::class)->assertRedirect(ProductResource::getUrl('create', ['stock' => 1]));
        Livewire::withQueryParams(['stock' => 1])->test(CreateProduct::class)->assertSchemaStateSet(['add_batch' => true]);
    }

    public function test_deleting_a_product_says_what_else_is_lost(): void
    {
        $product = Product::factory()->for($this->household)->create(['name' => 'Beans']);
        Batch::factory()->for($product)->create(['quantity' => 4]);
        Batch::factory()->for($product)->create(['quantity' => 2]);

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->mountAction('delete')
            ->assertMountedActionModalSee('Delete Beans?')
            ->assertMountedActionModalSee("6 packages in stock and the product's history are deleted, too.");
    }

    public function test_the_expiry_status_is_written_out(): void
    {
        $product = Product::factory()->for($this->household)->create();
        Batch::factory()->for($product)->create(['best_before' => today()->subDay()]);
        Batch::factory()->for($product)->create(['best_before' => today()->addDays(5)]);

        Livewire::test(ListBatches::class)
            ->assertTableColumnHasDescription('best_before', 'Expired', Batch::query()->orderBy('best_before')->first())
            ->assertTableColumnHasDescription('best_before', 'Eat soon', Batch::query()->orderByDesc('best_before')->first());
    }

    public function test_equipment_details_are_escaped_below_the_status(): void
    {
        $item = EquipmentItem::factory()->for($this->household)->create(['location' => '<b>Cellar</b>']);

        Livewire::test(ListEquipment::class)
            ->assertSee($item->status()->getLabel())
            ->assertSee('<b>Cellar</b>')
            ->assertDontSee('<b>Cellar</b>', false);
        $this->assertSame(EquipmentStatus::Ok, $item->status());
    }

    public function test_an_invalid_barcode_says_what_to_enter(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm(['barcode' => '123'])
            ->call('create')
            ->assertHasFormErrors(['barcode'])
            ->assertSee('Please enter 8 to 14 digits.');
    }
}
