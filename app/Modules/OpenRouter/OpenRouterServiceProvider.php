<?php

namespace App\Modules\OpenRouter;

use App\Modules\OpenRouter\Filament\Pages\PhotoAssistant;
use App\Modules\OpenRouter\Support\OpenRouterData;
use App\Registries\HouseholdDataRegistry;
use App\Registries\NavigationRegistry;
use App\Registries\PhotoReaderRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * OpenRouter module: reads product details and the best-before date from photos,
 * with the AI model and the API key of the person who takes them. The
 * installation has no key of its own and pays nothing.
 */
class OpenRouterServiceProvider extends ServiceProvider
{
    public const MODULE = 'openrouter';

    public function register(): void
    {
        // The connection is stored data, so it stays in the export even when the module is turned off.
        $this->app->afterResolving(HouseholdDataRegistry::class, function (HouseholdDataRegistry $data): void {
            $data->register(self::MODULE, new OpenRouterData);
        });

        if (! config('services.openrouter.enabled')) {
            return;
        }

        $this->app->afterResolving(PhotoReaderRegistry::class, function (PhotoReaderRegistry $registry): void {
            $registry->register(self::MODULE, $this->app->make(OpenRouterPhotoReader::class));
        });

        $this->app->afterResolving(NavigationRegistry::class, function (NavigationRegistry $navigation): void {
            $navigation->page(self::MODULE, PhotoAssistant::class);
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
