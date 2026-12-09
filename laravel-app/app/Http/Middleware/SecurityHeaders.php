<?php

namespace App\Http\Middleware;

/**
 * Baseline browser headers. A strict content-security policy is not set here
 * because the ERP pages still ship inline scripts.
 */
class SecurityHeaders
{
    public function handle($request, $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        return $response;
    }
}
