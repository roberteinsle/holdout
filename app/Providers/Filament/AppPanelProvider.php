<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Overview;
use App\Filament\Pages\Profile;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ShowLandingPage;
use App\Http\Middleware\SignOutBlocked;
use App\Registries\DashboardRegistry;
use App\Registries\NavigationRegistry;
use App\Support\Palette;
use App\Support\TabBar;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('')
            ->brandName('Holdout')
            ->brandLogo(fn (): string => asset('logo.svg'))
            ->darkModeBrandLogo(fn (): string => asset('logo-dark.svg'))
            ->brandLogoHeight('2rem')
            // Replaces Filament's viewport tag (the last one counts): on iPhones the page reaches into the rounded
            // corners, and only viewport-fit=cover tells the CSS how much room to leave there.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">')
            // Favicons, the iOS home-screen icon, theme colour and the manifest.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('partials.head-icons')->render())
            // Legal notice, terms of use and privacy policy must be reachable from everywhere.
            ->renderHook(PanelsRenderHook::FOOTER, fn (): string => view('partials.legal-links')->render())
            // Tab bar on phones: the places used most, from the NavigationRegistry.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => auth()->check() ? view('partials.tab-bar', ['tabs' => TabBar::items()])->render() : '')
            // Passkeys on the profile page.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => Blade::render("@vite('resources/js/passkeys.js')"))
            // Warn before unsaved entries are lost: Filament on reload and close, our dialog on links (iPhones only know the latter).
            ->unsavedChangesAlerts()
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => auth()->check() ? view('partials.unsaved-changes')->render() : '')
            // Say that the next page is loading: an app on the home screen has no browser bar for it.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('partials.page-loading')->render())
            ->viteTheme('resources/css/filament/app/theme.css')
            ->colors(Palette::filament())
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            // Modules register their resources and pages in the NavigationRegistry.
            ->resources(app(NavigationRegistry::class)->resources())
            ->pages(app(NavigationRegistry::class)->pages())
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // Dashboard widgets come from the DashboardRegistry (core and modules).
            ->widgets(app(DashboardRegistry::class)->widgets())
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                SetLocale::class,
                SignOutBlocked::class,
                ShowLandingPage::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationItems([
                // Always last, and only for whoever runs the installation.
                NavigationItem::make('admin')
                    ->label(fn (): string => __('Administration'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->sort(1000)
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->url(fn (): string => Overview::getUrl(panel: 'admin')),
            ])
            ->userMenuItems([
                'profile' => Action::make('profile')
                    ->label(fn (): string => __('Profile'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->url(fn (): string => Profile::getUrl()),
                Action::make('admin')
                    ->label(fn (): string => __('Administration'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->url(fn (): string => Overview::getUrl(panel: 'admin')),
            ]);
    }
}
