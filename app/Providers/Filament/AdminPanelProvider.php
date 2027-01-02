<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\RequirePasskey;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SignOutBlocked;
use App\Support\Palette;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The area for whoever runs the installation (User::isAdmin()): households and accounts,
 * never their supply. Nothing from the modules is registered here on purpose.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('verwaltung')
            ->brandName('Holdout')
            ->brandLogo(fn (): string => asset('logo.svg'))
            ->darkModeBrandLogo(fn (): string => asset('logo-dark.svg'))
            ->brandLogoHeight('2rem')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('partials.head-icons')->render())
            ->renderHook(PanelsRenderHook::FOOTER, fn (): string => view('partials.legal-links')->render())
            // Warn before unsaved entries are lost: Filament on reload and close, our dialog on links (iPhones only know the latter).
            ->unsavedChangesAlerts()
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => auth()->check() ? view('partials.unsaved-changes')->render() : '')
            // Say that the next page is loading: an app on the home screen has no browser bar for it.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('partials.page-loading')->render())
            ->viteTheme('resources/css/filament/app/theme.css')
            ->colors(Palette::filament())
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                SetLocale::class,
                SignOutBlocked::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RequirePasskey::class,
            ], isPersistent: true)
            ->navigationItems([
                // Directly below the overview.
                NavigationItem::make('app')
                    ->label(fn (): string => __('Back to the app'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->sort(0)
                    ->url(fn (): string => url('/')),
            ])
            ->userMenuItems([
                Action::make('app')
                    ->label(fn (): string => __('Back to the app'))
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn (): string => url('/')),
            ]);
    }
}
