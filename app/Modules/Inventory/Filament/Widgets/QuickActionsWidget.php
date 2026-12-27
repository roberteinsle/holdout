<?php

namespace App\Modules\Inventory\Filament\Widgets;

use App\Modules\Inventory\Filament\Pages\Scan;
use App\Modules\Inventory\Filament\Resources\Batches\BatchResource;
use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
use App\Modules\Inventory\Models\Product;
use Filament\Widgets\Widget;

/** Dashboard: the two things done most often, as big buttons for the phone. An empty supply gets a first step instead. */
class QuickActionsWidget extends Widget
{
    protected string $view = 'inventory::widgets.quick-actions';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected function getViewData(): array
    {
        return [
            'empty' => ! Product::query()->where('household_id', auth()->user()->household_id)->exists(),
            'addProductUrl' => ProductResource::getUrl('create', ['stock' => 1]),
            'scanUrl' => Scan::getUrl(),
            'addBatchUrl' => BatchResource::getUrl('create'),
        ];
    }
}
