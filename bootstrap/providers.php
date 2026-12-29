<?php

use App\Modules\Equipment\EquipmentServiceProvider;
use App\Modules\Inventory\InventoryServiceProvider;
use App\Modules\OpenFoodFacts\OpenFoodFactsServiceProvider;
use App\Modules\OpenRouter\OpenRouterServiceProvider;
use App\Modules\Supply\SupplyServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;

return [
    AppServiceProvider::class,
    // Modules: each registers its parts in the registries (app/Registries).
    SupplyServiceProvider::class,
    InventoryServiceProvider::class,
    OpenFoodFactsServiceProvider::class,
    OpenRouterServiceProvider::class,
    EquipmentServiceProvider::class,
    AppPanelProvider::class,
    AdminPanelProvider::class,
];
