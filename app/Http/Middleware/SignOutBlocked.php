<?php

namespace App\Http\Middleware;

use App\Support\Operator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocked people are signed out with their next request, on every device and
 * however they signed in. They only learn about it after proving who they are.
 */
class SignOutBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isBlocked()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Livewire and scripts cannot follow a redirect to a page; 419 makes Livewire offer a reload.
        abort_if($request->expectsJson() || $request->hasHeader('X-Livewire'), 419);

        $contact = Operator::get('email');

        return redirect()->route('login')->withErrors([
            'email' => $contact === null
                ? __('This account is blocked.')
                : __('This account is blocked. Questions? Write to :email.', ['email' => $contact]),
        ]);
    }
}
