<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', (string) config('security.headers.frame_options', 'SAMEORIGIN'));
        $response->headers->set('Referrer-Policy', (string) config('security.headers.referrer_policy', 'strict-origin-when-cross-origin'));
        $response->headers->set('Permissions-Policy', (string) config('security.headers.permissions_policy', 'camera=(), microphone=(), geolocation=(), payment=()'));
        $response->headers->remove('X-Powered-By');

        if ((bool) config('security.headers.csp_enabled', true) && ! $response->headers->has('Content-Security-Policy')) {
            $isAdminOrLivewire = $request->is('admin') || $request->is('admin/*') || $request->is('livewire/*');
            $scriptSrc = $isAdminOrLivewire
                ? "script-src 'self' 'unsafe-inline' 'unsafe-eval'"
                : "script-src 'self' 'unsafe-inline'";

            $csp = implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "img-src 'self' data: https:",
                "font-src 'self' data:",
                "style-src 'self' 'unsafe-inline'",
                $scriptSrc,
                "object-src 'none'",
            ]);

            $response->headers->set('Content-Security-Policy', $csp);
        }

        if ($request->isSecure() || app()->environment('production')) {
            $maxAge = max(0, (int) config('security.headers.hsts_max_age', 31536000));
            if ($maxAge > 0) {
                $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}; includeSubDomains");
            }
        }

        return $response;
    }
}
