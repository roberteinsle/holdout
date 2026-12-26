<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Equipment\Enums\CheckResult;
use App\Modules\Equipment\Models\EquipmentItem;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Product;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_export_contains_the_own_household_only(): void
    {
        $this->seed(CategorySeeder::class);
        $owner = User::factory()->owner()->create(['name' => 'Alex']);
        $member = User::factory()->for($owner->household)->create(['name' => 'Sam']);
        $owner->household->invitations()->create(['email' => 'new@example.com', 'role' => 'member', 'token_hash' => 'secret-hash', 'expires_at' => now()->addDay()]);
        $this->actingAs($member);
        Batch::factory()->for(Product::factory()->for($owner->household)->create(['name' => 'Rice']))->create(['quantity' => 4]);
        EquipmentItem::factory()->for($owner->household)->create(['name' => 'Radio'])->recordCheck(CheckResult::Ok, $member);
        Batch::factory()->for(Product::factory()->create(['name' => 'Foreign rice']))->create();
        EquipmentItem::factory()->create(['name' => 'Foreign radio']);

        $response = $this->get('/export')->assertOk()->assertDownload('holdout-'.now()->toDateString().'.json')
            ->assertJsonPath('account.name', 'Sam')
            ->assertJsonPath('household.invitations', [])
            ->assertJsonPath('products.0.batches.0.packages', 4)
            ->assertJsonPath('equipment.0.checks.0.person', 'Sam')
            ->assertJsonCount(1, 'products')
            ->assertJsonCount(1, 'equipment');
        $this->assertStringNotContainsString('Foreign', $response->getContent());

        $export = $this->actingAs($owner)->get('/export')->assertJsonPath('household.invitations.0.email', 'new@example.com');
        $this->assertStringNotContainsString('secret-hash', $export->getContent());
    }

    public function test_guests_cannot_export(): void
    {
        $this->get('/export')->assertRedirect('/login');
    }
}
