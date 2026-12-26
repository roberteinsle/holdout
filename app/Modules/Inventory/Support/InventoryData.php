<?php

namespace App\Modules\Inventory\Support;

use App\Models\Household;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Location;
use App\Modules\Inventory\Models\Movement;
use App\Modules\Inventory\Models\Product;
use App\Registries\HouseholdData;

class InventoryData implements HouseholdData
{
    public function export(Household $household): array
    {
        return [
            'locations' => Location::query()->where('household_id', $household->id)->orderBy('id')->get()
                ->map(fn (Location $location): array => $location->only(['name', 'note']))->all(),
            'products' => Product::query()->where('household_id', $household->id)->with(['category', 'batches.location'])->orderBy('id')->get()
                ->map(fn (Product $product): array => [
                    'name' => $product->name,
                    'brand' => $product->brand,
                    'barcode' => $product->barcode,
                    'category' => $product->category?->name,
                    'package' => $product->package_value.' '.$product->package_unit->value,
                    'has_photo' => $product->image_path !== null,
                    'batches' => $product->batches->map(fn (Batch $batch): array => [
                        'packages' => $batch->quantity,
                        'best_before' => $batch->best_before?->toDateString(),
                        'location' => $batch->location?->name,
                        'note' => $batch->note,
                    ])->all(),
                ])->all(),
            'history' => Movement::query()->forHousehold($household->id)->with(['product', 'user'])->orderBy('id')->get()
                ->map(fn (Movement $movement): array => [
                    'at' => $movement->created_at?->toIso8601String(),
                    'person' => $movement->user?->name,
                    'product' => $movement->product?->name,
                    'type' => $movement->type->value,
                    'packages' => $movement->quantity,
                    'note' => $movement->note,
                ])->all(),
        ];
    }

    public function deleteFiles(Household $household): void
    {
        // Deleting the model removes its photo file, too.
        Product::query()->where('household_id', $household->id)->whereNotNull('image_path')->get()->each->delete();
    }
}
