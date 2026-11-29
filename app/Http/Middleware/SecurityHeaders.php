<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global response headers the web server doesn't already send.
 *
 * X-Frame-Options and X-Content-Type-Options come from the server config in
 * production and are left alone here. There is deliberately no
 * Content-Security-Policy: the pages rely on inline scripts, Livewire/Alpine
 * and Google Fonts, and a policy needs auditing against those first.
 */
class SecurityHeaders
{
    /** One year; no includeSubDomains or preload — subdomains are hosted separately. */
    public const HSTS = 'max-age=31536000';

    public const REFERRER_POLICY = 'strict-origin-when-cross-origin';

    /** Nothing on the site uses these device or payment APIs. */
    public const PERMISSIONS_POLICY = 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;

        if ($request->isSecure() && app()->isProduction() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', self::HSTS);
        }

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', self::REFERRER_POLICY);
        }

        if (! $headers->has('Permissions-Policy')) {
            $headers->set('Permissions-Policy', self::PERMISSIONS_POLICY);
        }

        return $response;
    }
}
