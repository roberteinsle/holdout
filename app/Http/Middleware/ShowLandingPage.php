<?php

namespace App\Http\Middleware;

use App\Support\LandingPage;
use App\Support\Registration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "/" is the dashboard for people who are signed in and, with open registration, the landing page for everyone else. */
class ShowLandingPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->path() === '/' && $request->user() === null && Registration::isOpenToEveryone()) {
            return LandingPage::response($request);
        }

        return $next($request);
    }
}
