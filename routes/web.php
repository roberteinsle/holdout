<?php

use App\Filament\Pages\Profile;
use App\Http\Controllers\Auth\CodeLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationRequestController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PrintoutController;
use App\Http\Middleware\SetLocale;
use App\Support\LandingPage;
use App\Support\Locales;
use App\Support\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The app itself (dashboard etc.) is the Filament panel mounted at "/".

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'sendLink'])
        ->middleware('throttle:magic-link')
        ->name('login.send');
    Route::get('/login/sent', [LoginController::class, 'sent'])->name('login.sent');
    Route::get('/login/link/{token}', [LoginController::class, 'confirm'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('login.confirm');
    Route::post('/login/link/{token}', [LoginController::class, 'consume'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:token')
        ->name('login.consume');

    Route::get('/login/code', [CodeLoginController::class, 'show'])->name('login.code');
    Route::post('/login/code', [CodeLoginController::class, 'store'])
        ->middleware('throttle:code-login')
        ->name('login.code.store');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');
    Route::get('/register/{token}', [RegisterController::class, 'showInvited'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('register.invited');
    Route::post('/register/{token}', [RegisterController::class, 'storeInvited'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:token')
        ->name('register.invited.store');

    Route::get('/invitation-request', [InvitationRequestController::class, 'show'])->name('invitation-request');
    Route::post('/invitation-request', [InvitationRequestController::class, 'store'])
        ->middleware('throttle:invitation-request')
        ->name('invitation-request.store');
    Route::get('/invitation-request/sent', [InvitationRequestController::class, 'sent'])->name('invitation-request.sent');
    Route::get('/invitation-request/confirm/{token}', [InvitationRequestController::class, 'confirm'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('invitation-request.confirm');
    Route::post('/invitation-request/confirm/{token}', [InvitationRequestController::class, 'storeConfirmation'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:token')
        ->name('invitation-request.confirm.store');
    Route::get('/invitation-request/confirmed', [InvitationRequestController::class, 'confirmed'])->name('invitation-request.confirmed');

    Route::get('/invitations/{token}', [InvitationController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:token')
        ->name('invitations.accept');
});

// Paper emergency copy (printout): a plain page outside the panel, in the person's language.
Route::middleware(['auth', SetLocale::class])
    ->get('/printout', PrintoutController::class)
    ->name('printout');

// Everything stored about the person and their household, as a file.
Route::middleware(['auth', 'throttle:10,60'])->get('/export', ExportController::class)->name('export');

// Opening the admin area asks for the passkey (RequirePasskey); the app itself stays signed in.
Route::middleware('auth')->get('/verwaltung/passkey', function (Request $request) {
    abort_unless($request->user()->isAdmin(), 403);

    return view('auth.admin-passkey', [
        'hasPasskey' => $request->user()->hasPasskeysEnabled(),
        'profileUrl' => Profile::getUrl(panel: 'app'),
    ]);
})->name('admin.passkey');

// After deleting an account: also clears the offline copy (service worker, cache) on this device.
Route::middleware('guest')
    ->get('/goodbye', fn () => response()->view('auth.goodbye')->header('Clear-Site-Data', '"cache", "storage"'))
    ->name('goodbye');

Route::get('/legal-notice', [LegalController::class, 'notice'])->name('legal.notice');
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');

Route::get('/robots.txt', [DiscoveryController::class, 'robots']);
Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap']);
Route::get('/llms.txt', [DiscoveryController::class, 'llms']);

// The landing page in a fixed language; "/" itself is handled by the ShowLandingPage middleware.
Route::get('/{locale}', function (Request $request, string $locale) {
    return Registration::isPublic() ? LandingPage::response($request, $locale) : redirect('/');
})->whereIn('locale', Locales::codes())->name('landing');
