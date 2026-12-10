<?php

namespace App\Http\Middleware;

use App\Services\RedirectResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceCanonicalHostAndRedirects
{
    public function __construct(private readonly RedirectResolver $redirects) {}

    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if ($path === '/up') {
            return $next($request);
        }

        if ($this->requiresStagingAuth()) {
            $expectedUser = (string) config('seo.staging_basic_auth_user');
            $expectedPass = (string) config('seo.staging_basic_auth_password');
            $givenUser = (string) ($request->getUser() ?? '');
            $givenPass = (string) ($request->getPassword() ?? '');

            if (! hash_equals($expectedUser, $givenUser) || ! hash_equals($expectedPass, $givenPass)) {
                return response('Authentication required.', 401, [
                    'WWW-Authenticate' => 'Basic realm="Staging"',
                    'X-Robots-Tag' => 'noindex, nofollow',
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        }

        $isSafeMethod = in_array($request->getMethod(), ['GET', 'HEAD'], true);
        $isAdmin = $path === '/admin' || str_starts_with($path, '/admin/');

        if ($isSafeMethod && ! $isAdmin && config('seo.enforce_canonical_host')) {
            $canonical = $this->canonicalRedirectUrl($request);
            if ($canonical !== null) {
                return redirect()->away($canonical, 301)->header('Cache-Control', 'no-store');
            }
        }

        if ($isSafeMethod
            && ! $isAdmin
            && ! str_starts_with($path, '/media/')
            && $path !== '/sitemap.xml'
            && $path !== '/robots.txt') {
            $target = $this->redirects->resolve($path);
            if ($target !== null) {
                return redirect($target, 301)->header('Cache-Control', 'no-store');
            }
        }

        return $next($request);
    }

    private function requiresStagingAuth(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        $user = config('seo.staging_basic_auth_user');
        $pass = config('seo.staging_basic_auth_password');

        return is_string($user) && $user !== '' && is_string($pass) && $pass !== '';
    }

    private function canonicalRedirectUrl(Request $request): ?string
    {
        $appUrl = (string) config('app.url');
        $parts = parse_url($appUrl);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        $requestHost = strtolower($request->getHost());
        $needsHttps = $scheme === 'https' && ! $request->isSecure();
        $needsHost = $requestHost !== $host;

        if (! $needsHttps && ! $needsHost) {
            return null;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $scheme.'://'.$host.$port.$request->getRequestUri();
    }
}
