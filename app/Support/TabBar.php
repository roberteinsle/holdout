<?php

namespace App\Support;

use App\Registries\NavigationRegistry;
use Filament\Pages\Dashboard;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;

/** The tab bar on phones: the start page, then the places from the NavigationRegistry. "More" (the full menu) is added in the view. */
class TabBar
{
    /** @return list<array{label: string, url: string, icon: mixed, active: bool}> */
    public static function items(): array
    {
        $tabs = array_map(fn (array $tab): array => [
            'label' => __($tab['label']),
            'url' => $tab['class']::getUrl(),
            'icon' => $tab['class']::getNavigationIcon(),
            'active' => collect([$tab['class'], ...$tab['also']])->contains(fn (string $class): bool => self::isOn($class)),
        ], app(NavigationRegistry::class)->tabs());

        return [
            ['label' => __('Start page'), 'url' => Dashboard::getUrl(), 'icon' => Heroicon::OutlinedHome, 'active' => self::isOn(Dashboard::class)],
            ...$tabs,
        ];
    }

    /** @param class-string $class page or resource; a resource counts with all its pages */
    private static function isOn(string $class): bool
    {
        return is_subclass_of($class, Resource::class)
            ? request()->routeIs($class::getRouteBaseName().'.*')
            : request()->routeIs($class::getRouteName());
    }
}
