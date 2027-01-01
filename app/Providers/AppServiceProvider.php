<?php

namespace App\Providers;

use App\Filament\Pages\ShoppingListPage;
use App\Filament\Support\ButtonComponent;
use App\Filament\Widgets\SupplyStatusWidget;
use App\Http\Responses\PasskeyConfirmationResponse;
use App\Http\Responses\PasskeyLoginResponse;
use App\Printout\SupplySection;
use App\Registries\CategoryRegistry;
use App\Registries\DashboardRegistry;
use App\Registries\HouseholdDataRegistry;
use App\Registries\NavigationRegistry;
use App\Registries\PhotoReaderRegistry;
use App\Registries\PrintoutRegistry;
use App\Registries\ProductLookupRegistry;
use App\Registries\StockRegistry;
use App\Support\Operator;
use Filament\Support\View\Components\ButtonComponent as FilamentButtonComponent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyConfirmationResponse as PasskeyConfirmationResponseContract;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Filled buttons follow the Holdout colour roles (see App\Support\Palette).
        $this->app->bind(FilamentButtonComponent::class, ButtonComponent::class);

        // Registries: modules register into them, core features only read from them.
        $this->app->singleton(CategoryRegistry::class);
        $this->app->singleton(NavigationRegistry::class);
        $this->app->singleton(ProductLookupRegistry::class);
        $this->app->singleton(PhotoReaderRegistry::class);
        $this->app->singleton(StockRegistry::class);
        $this->app->singleton(DashboardRegistry::class);
        $this->app->singleton(PrintoutRegistry::class);
        $this->app->singleton(HouseholdDataRegistry::class);

        // The operator's details from the admin area, read once per request.
        $this->app->scoped(Operator::SAVED, fn (): object => Operator::load());

        // Core's place in the tab bar on phones; "Start" and "More" are always there.
        $this->app->afterResolving(NavigationRegistry::class, function (NavigationRegistry $navigation): void {
            $navigation->tab(ShoppingListPage::class, 'Shopping', sort: 30);
        });

        // Core's own dashboard widget: days of supply and stock against target.
        $this->app->afterResolving(DashboardRegistry::class, function (DashboardRegistry $dashboard): void {
            $dashboard->widget('core', SupplyStatusWidget::class);
        });

        // A passkey sign-in counts as a recent confirmation for changing sign-in methods.
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);

        $this->app->singleton(PasskeyConfirmationResponseContract::class, PasskeyConfirmationResponse::class);

        // Core's section of the printout: days of supply and need per day.
        $this->app->afterResolving(PrintoutRegistry::class, function (PrintoutRegistry $printout): void {
            $printout->section('core', $this->app->make(SupplySection::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Requesting sign-in links: per IP and per address, also per hour and day, so nobody's inbox can be flooded.
        RateLimiter::for('magic-link', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('email:'.mb_strtolower((string) $request->input('email'))),
            Limit::perHour(15)->by('email-hour:'.mb_strtolower((string) $request->input('email'))),
            Limit::perDay(30)->by('email-day:'.mb_strtolower((string) $request->input('email'))),
            Limit::perDay(50)->by('ip-day:'.$request->ip()),
        ]);

        // Creating a household: every attempt can send an email to an address nobody has confirmed yet.
        // The limit for all together protects the mail account if a bot uses many IP addresses.
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perDay(20)->by('ip-day:'.$request->ip()),
            Limit::perHour(5)->by('email-hour:'.mb_strtolower((string) $request->input('email'))),
            // Someone who already has an account gets a sign-in link instead.
            Limit::perDay(10)->by('email-day:'.mb_strtolower((string) $request->input('email'))),
            Limit::perHour(100)->by('all'),
        ]);

        // Asking for an invitation: every request stores personal data and sends an email to an address nobody has confirmed yet.
        RateLimiter::for('invitation-request', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perDay(10)->by('ip-day:'.$request->ip()),
            // Someone who already has an account gets a sign-in link instead.
            // InvitationRequest::forget() resets these two.
            Limit::perHour(5)->by('email-hour:'.mb_strtolower((string) $request->input('email'))),
            Limit::perDay(10)->by('email-day:'.mb_strtolower((string) $request->input('email'))),
            Limit::perHour(30)->by('all'),
        ]);

        // Code sign-in: a 6-digit code must not be guessable, so limit per address per hour and day too.
        RateLimiter::for('code-login', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('email:'.mb_strtolower((string) $request->input('email'))),
            Limit::perHour(20)->by('email-hour:'.mb_strtolower((string) $request->input('email'))),
            Limit::perDay(50)->by('email-day:'.mb_strtolower((string) $request->input('email'))),
        ]);

        // Redeeming sign-in links and invitations.
        RateLimiter::for('token', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
