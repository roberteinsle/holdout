<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Behind Cloudflare's proxy every request seems to come from one of Cloudflare's servers, and people
 * who have nothing to do with each other would share the limits per IP address. Cloudflare names the
 * visitor in a header. It only counts when the request really came through Cloudflare: anyone who
 * reaches the server directly could write anything into it.
 */
class VisitorAddressBehindCloudflare
{
    /** https://www.cloudflare.com/ips/, as of 2026-12-26 */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $visitor = $request->header('CF-Connecting-IP');

        if (is_string($visitor)
            && filter_var($visitor, FILTER_VALIDATE_IP) !== false
            && IpUtils::checkIp($this->sender($request), self::CLOUDFLARE)) {
            // The reverse proxy in front of the app is trusted (bootstrap/app.php), so this becomes $request->ip().
            $request->headers->set('X-Forwarded-For', $visitor);
        }

        return $next($request);
    }

    /** Who connected to our reverse proxy: it adds that address last. Earlier ones can be made up. */
    private function sender(Request $request): string
    {
        $chain = explode(',', (string) $request->header('X-Forwarded-For'));

        return trim(end($chain)) ?: (string) $request->ip();
    }
}
