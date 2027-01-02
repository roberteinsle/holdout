<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\HouseholdSettings;
use App\Filament\Pages\ShoppingListPage;
use App\Support\CategoryStatus;
use App\Support\StockLevel;
use App\Support\SupplyStatus;
use Filament\Widgets\Widget;

/**
 * Dashboard: how many days the supply lasts and, per category, how far the
 * stock covers the target. Details are on the Household page.
 */
class SupplyStatusWidget extends Widget
{
    protected string $view = 'filament.widgets.supply-status';

    /** The most important number comes with the page, without a placeholder first. */
    protected static bool $isLazy = false;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $household = auth()->user()->household->load('members');
        $status = app(SupplyStatus::class)->for($household);
        $days = SupplyStatus::daysOfSupply($status);

        return [
            'status' => $status,
            'daysOfSupply' => $days,
            'target' => $household->target_days,
            'overall' => StockLevel::for($days, $household->target_days),
            'limitedBy' => SupplyStatus::limitedBy($status),
            // Nothing recorded at all: no red "missing" for every category yet.
            'empty' => $status->every(fn (CategoryStatus $item): bool => $item->stock <= 0 && $item->expired <= 0),
            'people' => $household->memberTotal(),
            'detailsUrl' => HouseholdSettings::getUrl(),
            'shoppingUrl' => ShoppingListPage::getUrl(),
        ];
    }
}
