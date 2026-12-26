<?php

namespace App\Http\Middleware;

use App\Support\PasskeyProof;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only with a passkey used in this session, see PasskeyProof. Runs after Authenticate, also for Livewire requests. */
class RequirePasskey
{
    public function handle(Request $request, Closure $next): Response
    {
        return PasskeyProof::has(auth()->user()) ? $next($request) : redirect()->guest(route('admin.passkey'));
    }
}
